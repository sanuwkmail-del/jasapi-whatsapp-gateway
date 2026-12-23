<?php

namespace App\Http\Controllers;

use App\Models\Instance;
use App\Services\WhatsAppEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiGatewayController extends Controller
{
    public function __construct(private WhatsAppEngineService $engine) {}

    private function authorizeInstance(string $instanceCode, string $apiToken): ?Instance
    {
        return Instance::where('instance_code', $instanceCode)
            ->where('api_token', $apiToken)
            ->first();
    }

    private function dispatchAuthorizedMessage(string $instanceCode, string $apiToken, ?string $phone, string $message, array $media = []): JsonResponse
    {
        $instance = $this->authorizeInstance($instanceCode, $apiToken);
        if (! $instance) {
            return response()->json(['error' => 'Invalid instance or API token'], 401);
        }

        if ($instance->status !== 'authorized') {
            return response()->json(['error' => 'Instance is not authorized. Scan QR first.'], 409);
        }

        if (! $phone) {
            return response()->json(['error' => 'chatId (or phone) is required'], 422);
        }

        $log = $this->engine->enqueueMessage($instance, $phone, $message, $media);

        return response()->json([
            'status' => 'success',
            'idMessage' => 'XOFT_' . $log->id,
            'message' => $media === [] ? 'Message sent successfully' : 'File sent successfully',
        ]);
    }

    public function sendMessage(Request $request, string $instanceCode, string $apiToken)
    {
        $phone = $request->input('chatId') ?? $request->input('phone');
        $message = (string) ($request->input('message') ?? $request->input('text') ?? $request->input('caption') ?? '');
        $fileUrl = $request->input('urlFile') ?? $request->input('fileUrl');

        if ($message === '' && ! $fileUrl) {
            return response()->json(['error' => 'chatId (or phone) and message (or urlFile) are required'], 422);
        }

        $media = $fileUrl ? [
            'media_url' => (string) $fileUrl,
            'media_name' => $request->input('fileName'),
        ] : [];

        return $this->dispatchAuthorizedMessage($instanceCode, $apiToken, $phone ? (string) $phone : null, $message, $media);
    }

    public function sendFileByUrl(Request $request, string $instanceCode, string $apiToken)
    {
        $phone = $request->input('chatId') ?? $request->input('phone');
        $fileUrl = $request->input('urlFile') ?? $request->input('fileUrl');
        $caption = (string) ($request->input('caption') ?? $request->input('message') ?? '');
        $fileName = $request->input('fileName');

        if (! $phone || ! $fileUrl || ! filter_var($fileUrl, FILTER_VALIDATE_URL)) {
            return response()->json(['error' => 'chatId (or phone) and a valid urlFile are required'], 422);
        }

        return $this->dispatchAuthorizedMessage($instanceCode, $apiToken, (string) $phone, $caption, [
            'media_url' => (string) $fileUrl,
            'media_name' => $fileName ? (string) $fileName : null,
        ]);
    }

    public function sendFileByUpload(Request $request, string $instanceCode, string $apiToken)
    {
        $request->validate([
            'file' => 'required|file|max:15360|mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,txt,zip',
            'fileName' => 'nullable|string|max:255',
            'caption' => 'nullable|string|max:4096',
            'message' => 'nullable|string|max:4096',
        ]);

        $phone = $request->input('chatId') ?? $request->input('phone');
        $caption = (string) ($request->input('caption') ?? $request->input('message') ?? '');
        $media = $this->engine->storeUploadedFile($request->file('file'), $request->input('fileName'));

        return $this->dispatchAuthorizedMessage($instanceCode, $apiToken, $phone ? (string) $phone : null, $caption, $media);
    }

    public function getState(string $instanceCode, string $apiToken)
    {
        $instance = $this->authorizeInstance($instanceCode, $apiToken);
        if (! $instance) {
            return response()->json(['error' => 'Invalid instance or API token'], 401);
        }

        $state = $this->engine->getStatus($instance);
        return response()->json([
            'stateInstance' => $state['status'] ?? $instance->status,
            'phone' => $state['phone'] ?? $instance->phone_number,
        ]);
    }

    public function getQr(string $instanceCode, string $apiToken)
    {
        $instance = $this->authorizeInstance($instanceCode, $apiToken);
        if (! $instance) {
            return response()->json(['error' => 'Invalid instance or API token'], 401);
        }

        $state = $this->engine->getStatus($instance);
        if (($state['status'] ?? null) === 'notAuthorized') {
            $state = $this->engine->startInstance($instance);
        }

        return response()->json([
            'type' => $state['status'] === 'authorized' ? 'alreadyLogged' : 'qrCode',
            'message' => $state['qr'] ?? null,
            'status' => $state['status'] ?? 'notAuthorized',
        ]);
    }

    public function engineWebhook(Request $request)
    {
        if ($request->header('X-Engine-Secret') !== config('xoftapi.engine_secret')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $instance = Instance::where('instance_code', $request->input('instanceCode'))->first();
        if (! $instance) {
            return response()->json(['ok' => true]);
        }

        $event = $request->input('event');

        if ($event === 'stateChanged') {
            $instance->update([
                'status' => $request->input('status', $instance->status),
                'phone_number' => $request->input('phone'),
            ]);
        }

        return response()->json(['ok' => true]);
    }
}
