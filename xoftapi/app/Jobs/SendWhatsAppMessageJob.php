<?php

namespace App\Jobs;

use App\Models\MessageLog;
use App\Services\WhatsAppEngineService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class SendWhatsAppMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $messageLogId) {}

    public function handle(WhatsAppEngineService $engine): void
    {
        $log = MessageLog::with('instance')->find($this->messageLogId);
        if (! $log || ! $log->instance || $log->status === 'sent') {
            return;
        }

        try {
            $result = $engine->sendDirect(
                $log->instance,
                $log->recipient_phone,
                (string) $log->message,
                [
                    'media_url' => $log->media_url,
                    'media_path' => $log->media_path,
                    'media_name' => $log->media_name,
                    'media_mime' => $log->media_mime,
                ]
            );

            $log->update([
                'status' => 'sent',
                'external_message_id' => $result['idMessage'] ?? null,
                'sent_at' => now(),
                'error_message' => null,
            ]);
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        } finally {
            if ($log->media_path && ! MessageLog::where('media_path', $log->media_path)->where('status', 'queued')->exists()) {
                Storage::disk('local')->delete($log->media_path);
            }
        }
    }
}
