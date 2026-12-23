<?php

namespace App\Services;

use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Instance;
use App\Models\MessageLog;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class WhatsAppEngineService
{
    private ?string $lastError = null;

    private function client(): PendingRequest
    {
        $baseUrl = rtrim(trim((string) config('xoftapi.engine_url')), '/');
        $secret = trim((string) config('xoftapi.engine_secret'));

        $options = [];
        if (defined('CURL_IPRESOLVE_V4')) {
            $options['curl'] = [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4];
        }

        $timeout = max(5, (int) config('xoftapi.engine_timeout', 30));

        return Http::baseUrl($baseUrl)
            ->withHeaders([
                'X-Engine-Secret' => $secret,
                'Accept' => 'application/json',
                'User-Agent' => 'XoftAPI-Gateway/1.0',
            ])
            ->withOptions($options)
            ->connectTimeout(min(25, $timeout))
            ->timeout($timeout);
    }

    public function engineHealthy(): bool
    {
        $this->lastError = null;
        try {
            $res = $this->client()->get('/health');
            if ($res->successful()) {
                return true;
            }
            $this->lastError = 'HTTP ' . $res->status();
            Log::warning('WA Engine health check non-2xx', [
                'url' => config('xoftapi.engine_url'),
                'status' => $res->status(),
                'body' => substr($res->body(), 0, 200),
            ]);
            return false;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            Log::warning('WA Engine health check failed', [
                'url' => config('xoftapi.engine_url'),
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function lastEngineError(): ?string
    {
        return $this->lastError;
    }

    public function getStatus(Instance $instance): array
    {
        try {
            $res = $this->client()->get("/instances/{$instance->instance_code}/status");
            if ($res->successful()) {
                $data = $res->json();
                $this->syncInstanceState($instance, $data['status'] ?? null, $data['phone'] ?? null);
                return $data;
            }
        } catch (\Throwable) {
            // Engine offline fallback
        }

        return [
            'instanceCode' => $instance->instance_code,
            'status' => $instance->status,
            'qr' => null,
            'phone' => $instance->phone_number,
            'engineOffline' => true,
        ];
    }

    public function startInstance(Instance $instance): array
    {
        $res = $this->client()->post("/instances/{$instance->instance_code}/start");
        $data = $res->json() ?? [];
        $this->syncInstanceState($instance, $data['status'] ?? 'connecting', $data['phone'] ?? null);
        return $data;
    }

    public function logoutInstance(Instance $instance): void
    {
        try {
            $this->client()->timeout(10)->post("/instances/{$instance->instance_code}/logout");
        } catch (\Throwable) {
            // Do not block instance disconnect/delete if engine is offline or socket timed out
        } finally {
            $instance->update([
                'status' => 'notAuthorized',
                'phone_number' => null,
            ]);
        }
    }

    public function sendDirect(Instance $instance, string $phone, string $message = '', array $media = []): array
    {
        $payload = [
            'phone' => $phone,
            'message' => $message,
        ];

        $hasMedia = false;

        if (! empty($media['media_path']) && Storage::disk('local')->exists($media['media_path'])) {
            $payload['fileBase64'] = base64_encode(Storage::disk('local')->get($media['media_path']));
            $payload['fileName'] = $media['media_name'] ?? basename($media['media_path']);
            $payload['mimeType'] = $media['media_mime'] ?? 'application/pdf';
            $hasMedia = true;
        } elseif (! empty($media['media_url'])) {
            $payload['fileUrl'] = $media['media_url'];
            if (! empty($media['media_name'])) {
                $payload['fileName'] = $media['media_name'];
            }
            if (! empty($media['media_mime'])) {
                $payload['mimeType'] = $media['media_mime'];
            }
            $hasMedia = true;
        }

        $client = $this->client();
        if ($hasMedia) {
            $client = $client->timeout(max(45, (int) config('xoftapi.engine_timeout', 30)));
        }

        $res = $client->post("/instances/{$instance->instance_code}/send", $payload);

        if (! $res->successful()) {
            throw new \RuntimeException($res->json('error') ?? 'Engine failed to send message');
        }

        return $res->json();
    }

    public function storeUploadedFile(UploadedFile $file, ?string $customName = null): array
    {
        $path = $file->store('wa_uploads', 'local');
        $name = $customName ?: $file->getClientOriginalName();
        $mime = $file->getMimeType();

        if (! $mime || in_array($mime, ['application/octet-stream', 'application/x-empty', 'inode/x-empty'], true)) {
            $mime = $file->getClientMimeType();
        }
        if ((! $mime || $mime === 'application/octet-stream') && str_ends_with(strtolower($name), '.pdf')) {
            $mime = 'application/pdf';
        }

        return [
            'media_path' => $path,
            'media_name' => $name,
            'media_mime' => $mime ?: 'application/octet-stream',
        ];
    }

    /**
     * Queue a message silently: first/idle message dispatches immediately (0s delay),
     * while consecutive/bulk messages are staggered by 5-15s with daily limit enforcement.
     */
    public function enqueueMessage(Instance $instance, string $phone, string $message = '', array $media = []): MessageLog
    {
        $minDelay = config('xoftapi.min_delay_seconds', 5);
        $maxDelay = config('xoftapi.max_delay_seconds', 15);
        $cleanPhone = $this->normalizePhone($phone);

        [$sendAt, $isImmediate] = Cache::lock("xoftapi_queue_{$instance->id}", 5)->block(3, function () use ($instance, $minDelay, $maxDelay) {
            $todayKey = "xoftapi_daily_{$instance->id}_" . now()->format('Y-m-d');
            $nextAtKey = "xoftapi_next_at_{$instance->id}";

            $count = Cache::increment($todayKey);
            if ($count === 1) {
                Cache::put($todayKey, 1, now()->endOfDay());
            }

            $now = now();
            $storedNext = Cache::get($nextAtKey);
            $lastScheduled = $storedNext ? Carbon::parse($storedNext) : null;

            if ($count > $instance->daily_limit) {
                $tomorrowStart = $now->copy()->addDay()->setTime(9, 0);
                $base = ($lastScheduled && $lastScheduled->greaterThan($tomorrowStart)) ? $lastScheduled : $tomorrowStart;
                $sendAt = $base->copy()->addSeconds(random_int($minDelay, $maxDelay));
                $immediate = false;
            } elseif (! $lastScheduled) {
                $sendAt = $now->copy();
                $immediate = true;
            } else {
                $candidate = $lastScheduled->copy()->addSeconds(random_int($minDelay, $maxDelay));
                if ($candidate->lessThanOrEqualTo($now)) {
                    $sendAt = $now->copy();
                    $immediate = true;
                } else {
                    $sendAt = $candidate;
                    $immediate = false;
                }
            }

            Cache::put($nextAtKey, $sendAt->toIso8601String(), now()->addDays(2));

            return [$sendAt, $immediate];
        });

        $log = MessageLog::create([
            'instance_id' => $instance->id,
            'recipient_phone' => $cleanPhone,
            'message' => $message,
            'media_url' => $media['media_url'] ?? null,
            'media_path' => $media['media_path'] ?? null,
            'media_name' => $media['media_name'] ?? null,
            'media_mime' => $media['media_mime'] ?? null,
            'status' => 'queued',
            'scheduled_at' => $sendAt,
        ]);

        $pending = SendWhatsAppMessageJob::dispatch($log->id);
        if (! $isImmediate) {
            $pending->delay($sendAt);
        }

        return $log;
    }

    public function normalizePhone(string $raw): string
    {
        if (str_contains($raw, '@g.us')) {
            return trim($raw);
        }

        $base = explode('@', $raw)[0];
        return preg_replace('/\D+/', '', $base) ?? trim($raw);
    }

    private function syncInstanceState(Instance $instance, ?string $status, ?string $phone): void
    {
        if (! $status) {
            return;
        }
        $updates = [];
        if ($instance->status !== $status) {
            $updates['status'] = $status;
        }
        if ($phone !== null && $instance->phone_number !== $phone) {
            $updates['phone_number'] = $phone;
        }
        if ($updates !== []) {
            $instance->update($updates);
        }
    }
}
