@extends('layouts.app')

@section('title', config('app.name', 'XoftAPI') . " — Instance #{$instance->instance_code}")

@push('styles')
<style>
    .console-hero-title {
        font-size: clamp(24px, 3vw, 34px);
        font-weight: 800;
        letter-spacing: -0.025em;
        color: #071949;
        line-height: 1.15;
    }

    .console-hero-id {
        display: inline-block;
        margin-top: 6px;
        padding: 4px 12px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.72);
        border: 1px solid rgba(255, 255, 255, 0.9);
        color: #0D42A6;
        font-weight: 700;
        font-size: 13px;
    }

    .back-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid rgba(187, 213, 250, 0.9);
        color: var(--navy);
        font-size: 12.5px;
        font-weight: 700;
        margin-bottom: 12px;
        transition: background 0.15s ease, transform 0.15s ease;
    }

    .back-pill:hover {
        background: #FFFFFF;
        transform: translateX(-2px);
    }

    .console-grid {
        display: grid;
        grid-template-columns: 370px 1fr;
        gap: 20px;
        align-items: start;
    }

    .accent-card {
        --accent-grad: linear-gradient(90deg, #1060EA 0%, #2CB5FA 100%);
        --accent-border: #C7DEFF;
        position: relative;
        overflow: hidden;
        background: var(--surface);
        border: 1.5px solid var(--accent-border);
        border-radius: 20px;
        box-shadow: var(--shadow-sm);
        padding: 0;
    }

    .accent-card::before {
        content: "";
        display: block;
        height: 5px;
        width: 100%;
        background: var(--accent-grad);
    }

    .accent-card.accent-green {
        --accent-grad: linear-gradient(90deg, #069E6E 0%, #37E0A5 100%);
        --accent-border: #B2EBD3;
    }

    .accent-card.accent-purple {
        --accent-grad: linear-gradient(90deg, #5A2ED2 0%, #9E7BFF 100%);
        --accent-border: #D4C5FC;
    }

    .accent-card.accent-orange {
        --accent-grad: linear-gradient(90deg, #E56B15 0%, #FFAE66 100%);
        --accent-border: #FCD3AA;
    }

    .accent-card-inner {
        padding: 20px 22px 22px;
    }

    .qr-box {
        background: linear-gradient(155deg, #F4F8FF 0%, #EBF3FF 100%);
        border: 1.5px dashed #BDD5FA;
        border-radius: 16px;
        padding: 20px;
        display: grid;
        place-items: center;
        min-height: 250px;
        margin: 14px 0;
        color: var(--navy);
        text-align: center;
    }

    .qr-box img {
        max-width: 224px;
        width: 100%;
        border-radius: 14px;
        background: #FFFFFF;
        padding: 8px;
        border: 1px solid #D3E4FC;
        box-shadow: 0 8px 20px rgba(14, 65, 168, 0.1);
    }

    .qr-connected-icon {
        width: 58px;
        height: 58px;
        border-radius: 50%;
        background: var(--emerald-bg);
        border: 1.5px solid var(--emerald-border);
        color: var(--emerald);
        display: grid;
        place-items: center;
        margin: 0 auto 10px;
        font-size: 26px;
        font-weight: 800;
    }

    .section-title {
        font-size: 16px;
        font-weight: 800;
        color: var(--navy);
        margin-bottom: 14px;
        padding-bottom: 11px;
        border-bottom: 1px solid #EEF2F8;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }

    .code-block {
        background: linear-gradient(145deg, #07173E 0%, #0D255C 100%);
        border: 1px solid #1C387A;
        border-radius: 14px;
        padding: 16px;
        font-family: 'JetBrains Mono', monospace;
        font-size: 12px;
        line-height: 1.6;
        color: #E3F4FF;
        overflow-x: auto;
        white-space: pre-wrap;
        word-break: break-all;
    }

    .tabs {
        display: flex;
        gap: 8px;
        margin-bottom: 14px;
        flex-wrap: wrap;
    }

    .tab-btn {
        background: #F4F7FC;
        border: 1px solid var(--border);
        color: var(--text-muted);
        padding: 7px 15px;
        border-radius: 999px;
        cursor: pointer;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 700;
        transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }

    .tab-btn:hover {
        color: var(--navy);
        background: #E8F1FF;
    }

    .tab-btn.active {
        background: linear-gradient(135deg, #104BC2 0%, #0A2E7A 100%);
        border-color: transparent;
        color: #FFFFFF;
        box-shadow: 0 5px 12px rgba(14, 65, 168, 0.22);
    }

    .log-item {
        padding: 13px 16px;
        border-radius: 14px;
        background: #F7FAFF;
        border: 1px solid #E3ECFA;
        margin-bottom: 10px;
    }

    .log-item:last-child { margin-bottom: 0; }

    .send-file-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 16px;
    }

    @media (max-width: 960px) {
        .console-grid { grid-template-columns: 1fr; }
    }

    @media (max-width: 640px) {
        .send-file-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
    <div class="hero-banner">
        <svg class="hero-banner-waves" viewBox="0 0 1200 220" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0,180 C220,120 440,220 720,120 C940,42 1080,86 1200,14 L1200,220 L0,220 Z" fill="rgba(22,104,230,0.28)"/>
            <path d="M0,100 C260,20 480,175 760,82 C970,12 1080,95 1200,45 L1200,0 L0,0 Z" fill="rgba(255,255,255,0.42)"/>
        </svg>

        <div class="hero-banner-content">
            <div>
                <a href="{{ route('instances.index') }}" class="back-pill">
                    <span>← Back to Instance List</span>
                </a>
                <div class="hero-kicker" style="display:block;">Instance Console</div>
                <h1 class="console-hero-title">{{ $instance->name }}</h1>
                <span class="console-hero-id mono">#{{ $instance->instance_code }}</span>
            </div>

            <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                <span id="liveStatusBadge" class="badge badge-{{ $instance->status }}" style="padding: 8px 16px; font-size: 13px; background-color: rgba(255,255,255,0.92);">
                    <span class="dot {{ $instance->status === 'authorized' ? 'dot-online' : ($instance->status === 'notAuthorized' ? 'dot-offline' : 'dot-warn') }}"></span>
                    <span id="liveStatusText">{{ $instance->status }}</span>
                </span>
                @if ($instance->status === 'authorized')
                    <form method="POST" action="{{ route('instances.logout', $instance) }}">
                        @csrf
                        <button type="submit" class="btn btn-danger btn-sm" style="padding: 8px 16px;">Disconnect WhatsApp</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="console-grid">
        <div style="display:flex; flex-direction:column; gap:18px;">
            <div class="accent-card accent-green">
                <div class="accent-card-inner">
                    <div class="section-title">
                        <span>WhatsApp Link</span>
                        <button type="button" class="btn btn-glass btn-sm" onclick="startQr()">Refresh QR</button>
                    </div>

                    <div id="qrArea" class="qr-box">
                        @if ($instance->status === 'authorized')
                            <div>
                                <div class="qr-connected-icon">✓</div>
                                <div style="font-weight: 800; font-size: 17px; color: var(--navy);">Device Connected</div>
                                <div class="mono" style="font-size: 13.5px; color: var(--emerald-dark); font-weight: 700; margin-top: 4px;">
                                    +{{ $instance->phone_number ?? 'Linked' }}
                                </div>
                            </div>
                        @elseif (!empty($liveState['qr']))
                            <img src="{{ $liveState['qr'] }}" alt="WhatsApp QR Code">
                        @else
                            <div>
                                <div style="font-weight: 700; margin-bottom: 12px; color: var(--navy);">Not Connected</div>
                                <button type="button" class="btn btn-primary btn-sm" onclick="startQr()">Generate QR Code</button>
                            </div>
                        @endif
                    </div>

                    <p style="font-size: 12.5px; color: var(--text-muted); line-height: 1.55;">
                        Open WhatsApp on your phone → <strong>Linked Devices</strong> → <strong>Link a Device</strong> and scan the QR code above.
                    </p>
                </div>
            </div>

            <div class="accent-card">
                <div class="accent-card-inner">
                    <div class="section-title">API Credentials</div>
                    <div style="margin-bottom: 12px;">
                        <label class="label">Instance ID</label>
                        <div style="display:flex; gap:8px;">
                            <input type="text" readonly class="input mono" value="{{ $instance->instance_code }}">
                            <button type="button" class="btn btn-glass btn-sm" onclick="copyText('{{ $instance->instance_code }}', this)">Copy</button>
                        </div>
                    </div>
                    <div style="margin-bottom: 14px;">
                        <label class="label">API Token</label>
                        <div style="display:flex; gap:8px;">
                            <input type="text" readonly class="input mono" value="{{ $instance->api_token }}">
                            <button type="button" class="btn btn-glass btn-sm" onclick="copyText('{{ $instance->api_token }}', this)">Copy</button>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('instances.token', $instance) }}" onsubmit="return confirm('Regenerate API token? Old tokens will stop working.')">
                        @csrf
                        <button type="submit" class="btn btn-glass btn-sm" style="width:100%;">Regenerate API Token</button>
                    </form>
                </div>
            </div>

            <div class="accent-card accent-purple">
                <div class="accent-card-inner">
                    <div class="section-title">Instance Settings</div>
                    <form method="POST" action="{{ route('instances.update', $instance) }}">
                        @csrf
                        @method('PUT')
                        <div style="margin-bottom:12px;">
                            <label class="label">Instance Name</label>
                            <input type="text" name="name" class="input" value="{{ $instance->name }}" required>
                        </div>
                        <div style="margin-bottom:16px;">
                            <label class="label">Daily Safe Limit ({{ $instance->sentTodayCount() }} used today)</label>
                            <input type="number" name="daily_limit" class="input" value="{{ $instance->daily_limit }}" min="1" max="5000" required>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width:100%;">Save Settings</button>
                    </form>
                </div>
            </div>
        </div>

        <div style="display:flex; flex-direction:column; gap:18px;">
            <div class="accent-card">
                <div class="accent-card-inner">
                    <div class="section-title">
                        <span>Send Message (Single or Bulk N Numbers)</span>
                        <span class="pill" style="background: var(--emerald-bg); border-color: var(--emerald-border); color: var(--emerald-dark);">Auto-paced delivery active</span>
                    </div>

                    <form method="POST" action="{{ route('instances.testSend', $instance) }}" enctype="multipart/form-data">
                        @csrf
                        <div style="margin-bottom: 14px;">
                            <label class="label">Phone Number(s) — Include country code (comma or new line for multiple numbers)</label>
                            <textarea name="phones" rows="2" class="textarea mono" placeholder="919876543210&#10;919876543211" required>{{ old('phones') }}</textarea>
                        </div>
                        <div style="margin-bottom: 14px;">
                            <label class="label">Message / Caption (Optional if sending PDF/File)</label>
                            <textarea name="message" rows="3" class="textarea" placeholder="Hello from {{ config('app.name', 'XoftAPI') }}!">{{ old('message') }}</textarea>
                        </div>
                        <div class="send-file-grid">
                            <div>
                                <label class="label">Attach PDF / Image / Document (Max 15 MB)</label>
                                <input type="file" name="file" class="input" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.txt,.zip" style="padding: 8px 10px;">
                            </div>
                            <div>
                                <label class="label">Or Public File / PDF URL (Optional)</label>
                                <input type="url" name="file_url" class="input" value="{{ old('file_url') }}" placeholder="https://example.com/invoice.pdf">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Send Message / File</button>
                    </form>
                </div>
            </div>

            <div class="accent-card accent-purple">
                <div class="accent-card-inner">
                    <div class="section-title">
                        <span>REST API Endpoints</span>
                        <button type="button" class="btn btn-glass btn-sm" onclick="copyActiveCurl(this)">Copy cURL</button>
                    </div>

                    <div class="tabs">
                        <button type="button" class="tab-btn active" onclick="switchApiTab('text', this)">Text Message</button>
                        <button type="button" class="tab-btn" onclick="switchApiTab('url', this)">PDF / File by URL</button>
                        <button type="button" class="tab-btn" onclick="switchApiTab('upload', this)">PDF / File Upload</button>
                    </div>

                    <div id="api-tab-text" class="code-block">curl -X POST "{{ url("/api/v1/instance/{$instance->instance_code}/sendMessage/{$instance->api_token}") }}" \
  -H "Content-Type: application/json" \
  -d '{
    "chatId": "919876543210",
    "message": "Hello from {{ config('app.name', 'XoftAPI') }}!"
  }'</div>

                    <div id="api-tab-url" class="code-block" style="display:none;">curl -X POST "{{ url("/api/v1/instance/{$instance->instance_code}/sendFileByUrl/{$instance->api_token}") }}" \
  -H "Content-Type: application/json" \
  -d '{
    "chatId": "919876543210",
    "urlFile": "https://example.com/invoice.pdf",
    "fileName": "invoice.pdf",
    "caption": "Here is your invoice"
  }'</div>

                    <div id="api-tab-upload" class="code-block" style="display:none;">curl -X POST "{{ url("/api/v1/instance/{$instance->instance_code}/sendFileByUpload/{$instance->api_token}") }}" \
  -F "chatId=919876543210" \
  -F "file=@/path/to/invoice.pdf" \
  -F "caption=Here is your invoice"</div>
                </div>
            </div>

            <div class="accent-card accent-orange">
                <div class="accent-card-inner">
                    <div class="section-title">
                        <span>Outbound Logs ({{ $logs->count() }})</span>
                    </div>

                    <div>
                        @forelse ($logs as $log)
                            <div class="log-item">
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px;">
                                    <span class="mono" style="font-weight:700; color:var(--navy);">+{{ $log->recipient_phone }}</span>
                                    <span class="badge badge-{{ $log->status }}">{{ $log->status }}</span>
                                </div>
                                @if ($log->media_name || $log->media_url)
                                    <div style="margin-bottom: 6px;">
                                        <span class="pill" style="font-size:11.5px; padding:3px 10px;">
                                            Attachment: {{ $log->media_name ?: $log->media_url }}
                                        </span>
                                    </div>
                                @endif
                                @if ($log->message !== '')
                                    <div style="font-size:13px; color:var(--text-body);">{{ $log->message }}</div>
                                @endif
                                @if ($log->error_message)
                                    <div style="font-size:12px; color:var(--danger); font-weight:600; margin-top:4px;">{{ $log->error_message }}</div>
                                @endif
                                <div style="font-size:11px; color:var(--text-muted); margin-top:6px;">
                                    Created: {{ $log->created_at->format('d M H:i:s') }}
                                    @if ($log->sent_at)
                                        • Delivered: {{ $log->sent_at->format('d M H:i:s') }}
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p style="color:var(--text-muted); font-size:13.5px;">No messages sent from this instance yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const startUrl = "{{ route('instances.start', $instance) }}";
    const statusUrl = "{{ route('instances.liveStatus', $instance) }}";
    let currentStatus = "{{ $instance->status }}";
    let activeApiTab = 'text';

    function switchApiTab(name, btn) {
        activeApiTab = name;
        ['text', 'url', 'upload'].forEach(t => {
            document.getElementById('api-tab-' + t).style.display = t === name ? 'block' : 'none';
        });
        document.querySelectorAll('.tabs .tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
    }

    function copyActiveCurl(btn) {
        const el = document.getElementById('api-tab-' + activeApiTab);
        if (el) copyText(el.innerText, btn);
    }

    async function startQr() {
        const area = document.getElementById('qrArea');
        area.innerHTML = '<div style="font-weight:700; color:var(--navy);">Initializing WhatsApp session...</div>';
        try {
            const res = await fetch(startUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            const data = await res.json();
            renderState(data);
        } catch (e) {
            area.innerHTML = '<div style="color:#D92D42; font-weight:700;">Engine offline. Start Node.js wa-engine first.</div>';
        }
    }

    function renderState(data) {
        if (!data || data.engineOffline) return;
        const badge = document.getElementById('liveStatusBadge');
        const statusText = document.getElementById('liveStatusText');
        const area = document.getElementById('qrArea');

        statusText.textContent = data.status;
        badge.className = 'badge badge-' + data.status;

        if (data.status === 'authorized') {
            if (currentStatus !== 'authorized') {
                location.reload();
                return;
            }
        } else if (data.qr) {
            area.innerHTML = `<img src="${data.qr}" alt="WhatsApp QR Code">`;
        } else if (data.status === 'connecting') {
            area.innerHTML = '<div style="font-weight:700; color:var(--navy);">Generating QR Code...</div>';
        }
        currentStatus = data.status;
    }

    setInterval(async () => {
        if (currentStatus === 'authorized') return;
        try {
            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            renderState(data);
        } catch {}
    }, 2500);
</script>
@endpush
