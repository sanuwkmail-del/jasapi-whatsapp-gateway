<?php

namespace App\Http\Controllers;

use App\Models\Instance;
use App\Services\WhatsAppEngineService;
use Illuminate\Http\Request;

class InstanceController extends Controller
{
    public function __construct(private WhatsAppEngineService $engine) {}

    public function index(Request $request)
    {
        $query = Instance::query()->latest();

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('instance_code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $instances = $query->get();

        // Sync live engine state for visible instances if engine is online
        $engineOnline = $this->engine->engineHealthy();
        if ($engineOnline) {
            foreach ($instances as $instance) {
                $this->engine->getStatus($instance);
            }
        }

        return view('instances.index', [
            'instances' => $instances,
            'engineOnline' => $engineOnline,
            'engineError' => $this->engine->lastEngineError(),
            'search' => $search,
            'statusFilter' => $status,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'daily_limit' => 'nullable|integer|min:1|max:5000',
            'webhook_url' => 'nullable|url|max:255',
        ]);

        $instance = Instance::create([
            'instance_code' => Instance::generateInstanceCode(),
            'name' => $data['name'],
            'api_token' => Instance::generateApiToken(),
            'daily_limit' => $data['daily_limit'] ?? config('xoftapi.default_daily_limit', 200),
            'webhook_url' => $data['webhook_url'] ?? null,
        ]);

        return redirect()->route('instances.show', $instance)
            ->with('success', "Instance #{$instance->instance_code} created.");
    }

    public function show(Instance $instance)
    {
        $engineOnline = $this->engine->engineHealthy();
        $liveState = $engineOnline ? $this->engine->getStatus($instance) : null;

        return view('instances.show', [
            'instance' => $instance->fresh(),
            'engineOnline' => $engineOnline,
            'liveState' => $liveState,
            'logs' => $instance->messageLogs()->limit(50)->get(),
        ]);
    }

    public function update(Request $request, Instance $instance)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'daily_limit' => 'required|integer|min:1|max:5000',
            'webhook_url' => 'nullable|url|max:255',
        ]);

        $instance->update($data);

        return back()->with('success', 'Instance settings updated.');
    }

    public function regenerateToken(Instance $instance)
    {
        $instance->update(['api_token' => Instance::generateApiToken()]);
        return back()->with('success', 'API token regenerated.');
    }

    public function start(Instance $instance)
    {
        try {
            $state = $this->engine->startInstance($instance);
            return response()->json($state);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'WA Engine offline: ' . $e->getMessage()], 503);
        }
    }

    public function liveStatus(Instance $instance)
    {
        return response()->json($this->engine->getStatus($instance));
    }

    public function logout(Instance $instance)
    {
        $this->engine->logoutInstance($instance);
        return back()->with('success', 'WhatsApp session disconnected.');
    }

    public function testSend(Request $request, Instance $instance)
    {
        $data = $request->validate([
            'phones' => 'required|string',
            'message' => 'nullable|string|max:4096',
            'file' => 'nullable|file|max:15360|mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,txt,zip',
            'file_url' => 'nullable|url|max:1000',
        ]);

        $messageText = trim((string) ($data['message'] ?? ''));
        $hasFile = $request->hasFile('file');
        $fileUrl = trim((string) ($data['file_url'] ?? ''));

        if ($messageText === '' && ! $hasFile && $fileUrl === '') {
            return back()->withErrors(['message' => 'Enter a message, upload a PDF/file, or provide a file URL.'])->withInput();
        }

        // Support single number or multiple numbers separated by newline or comma
        $targets = collect(preg_split('/[\r\n,]+/', $data['phones']))
            ->map(fn ($p) => trim($p))
            ->filter()
            ->unique()
            ->values();

        if ($targets->isEmpty()) {
            return back()->withErrors(['phones' => 'Enter at least one valid phone number.'])->withInput();
        }

        $media = [];
        if ($hasFile) {
            $media = $this->engine->storeUploadedFile($request->file('file'));
        } elseif ($fileUrl !== '') {
            $media = [
                'media_url' => $fileUrl,
                'media_name' => basename(parse_url($fileUrl, PHP_URL_PATH) ?: '') ?: null,
            ];
        }

        foreach ($targets as $phone) {
            $this->engine->enqueueMessage($instance, $phone, $messageText, $media);
        }

        $count = $targets->count();
        return back()->with('success', "{$count} message(s) sent successfully!");
    }

    public function destroy(Instance $instance)
    {
        $this->engine->logoutInstance($instance);
        $instance->delete();

        return redirect()->route('instances.index')
            ->with('success', 'Instance deleted.');
    }
}
