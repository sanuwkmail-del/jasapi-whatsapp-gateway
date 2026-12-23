<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'XoftAPI') . ' — WhatsApp Gateway Console')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy: #0B1D4D;
            --navy-deep: #07143A;
            --royal-blue: #1256D4;
            --royal-blue-hover: #0D44B0;
            --bright-blue: #1D7CF2;
            --sky-cyan: #22B8F0;
            --soft-blue-bg: #DCEBFF;
            --soft-blue-border: #BBD5FA;
            --focus-blue: rgba(29, 124, 242, 0.16);

            --emerald: #06A774;
            --emerald-dark: #046C4E;
            --emerald-bg: #DCF7EC;
            --emerald-border: #9CE6C7;

            --amber: #E56B15;
            --amber-dark: #B54F08;
            --amber-bg: #FFF1E3;
            --amber-border: #FCD1AA;

            --violet: #5B35D5;
            --violet-dark: #3B1E9B;
            --violet-bg: #ECE7FE;
            --violet-border: #CBC0FC;

            --danger: #D92D42;
            --danger-bg: #FEECEF;
            --danger-border: #F9BFC8;

            --bg-page: #F2F6FC;
            --surface: #FFFFFF;
            --surface-soft: #F6F9FE;
            --border: #DEE7F4;
            --text-main: #0F224F;
            --text-body: #334770;
            --text-muted: #5F7399;

            --shadow-xs: 0 2px 8px rgba(11, 29, 77, 0.04);
            --shadow-sm: 0 8px 24px rgba(18, 62, 148, 0.07);
            --shadow-md: 0 14px 36px rgba(18, 62, 148, 0.11);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--text-main);
            min-height: 100vh;
            background:
                radial-gradient(900px 420px at 8% 0%, rgba(34, 184, 240, 0.09), transparent 60%),
                radial-gradient(760px 380px at 94% 4%, rgba(91, 53, 213, 0.06), transparent 60%),
                var(--bg-page);
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        a { color: inherit; text-decoration: none; }

        .topbar {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 40;
            box-shadow: 0 4px 18px rgba(11, 29, 77, 0.04);
        }

        .container {
            max-width: 1240px;
            margin: 0 auto;
            padding: 0 24px;
        }

        .topbar-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 70px;
            gap: 16px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-logo-wrap {
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        .brand-logo {
            width: 44px;
            height: 44px;
            object-fit: contain;
            display: block;
            filter: drop-shadow(0 4px 10px rgba(18, 86, 212, 0.16));
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.15;
        }

        .brand-name {
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.025em;
            color: var(--navy);
        }

        .brand-sub {
            font-size: 10.5px;
            font-weight: 700;
            color: var(--text-muted);
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .engine-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            border: 1px solid transparent;
            white-space: nowrap;
        }

        .engine-pill.online {
            background: var(--emerald-bg);
            border-color: var(--emerald-border);
            color: var(--emerald-dark);
        }

        .engine-pill.offline {
            background: var(--danger-bg);
            border-color: var(--danger-border);
            color: var(--danger);
        }

        .pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 12px;
            border-radius: 999px;
            background: var(--surface-soft);
            border: 1px solid var(--border);
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
        }

        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            flex-shrink: 0;
        }

        .dot-online {
            background: var(--emerald);
            box-shadow: 0 0 0 3px rgba(6, 167, 116, 0.2);
        }
        .dot-offline {
            background: var(--danger);
            box-shadow: 0 0 0 3px rgba(217, 45, 66, 0.18);
        }
        .dot-warn {
            background: var(--amber);
            box-shadow: 0 0 0 3px rgba(229, 107, 21, 0.2);
        }

        .nav-pill-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 999px;
            background: linear-gradient(135deg, #E2EFFF 0%, #D3E6FF 100%);
            border: 1px solid var(--soft-blue-border);
            color: var(--navy);
            font-size: 13px;
            font-weight: 700;
            transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
            white-space: nowrap;
        }

        .nav-pill-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 14px rgba(18, 86, 212, 0.14);
        }

        .profile-menu {
            position: relative;
        }

        .profile-trigger {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 2px 6px 2px 2px;
            border-radius: 999px;
            border: none;
            background: transparent;
            cursor: pointer;
            color: var(--navy);
            transition: opacity 0.15s ease;
        }

        .profile-trigger:hover .profile-avatar,
        .profile-menu.open .profile-avatar {
            box-shadow: 0 0 0 4px var(--focus-blue);
            border-color: var(--bright-blue);
        }

        .profile-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 1.5px solid var(--soft-blue-border);
            background: linear-gradient(135deg, #E6F1FF 0%, #CBE0FF 100%);
            color: var(--navy);
            display: grid;
            place-items: center;
            transition: box-shadow 0.15s ease, border-color 0.15s ease;
        }

        .profile-dropdown {
            position: absolute;
            right: 0;
            top: calc(100% + 10px);
            min-width: 220px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: var(--shadow-md);
            padding: 14px;
            display: none;
            z-index: 50;
        }

        .profile-menu.open .profile-dropdown {
            display: block;
            animation: popIn 0.16s ease-out;
        }

        @keyframes popIn {
            from { opacity: 0; transform: translateY(-6px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .profile-meta {
            padding-bottom: 11px;
            margin-bottom: 11px;
            border-bottom: 1px solid var(--border);
        }

        .profile-meta-label {
            font-size: 10.5px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .profile-meta-name {
            font-size: 14px;
            font-weight: 700;
            color: var(--navy);
            margin-top: 2px;
            word-break: break-word;
        }

        .main {
            padding: 22px 0 60px;
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 22px;
            box-shadow: var(--shadow-sm);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 10px 18px;
            border-radius: 999px;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            border: 1px solid transparent;
            transition: transform 0.15s ease, background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
            white-space: nowrap;
        }

        .btn:active { transform: translateY(0); }

        .btn-primary {
            background: linear-gradient(135deg, #0E41A8 0%, #0A2E7A 100%);
            color: #FFFFFF;
            box-shadow: 0 6px 16px rgba(14, 65, 168, 0.24);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            background: linear-gradient(135deg, #134EC2 0%, #0C3891 100%);
            box-shadow: 0 10px 22px rgba(14, 65, 168, 0.3);
        }

        .btn-glass {
            background: var(--surface);
            color: var(--navy);
            border-color: var(--border);
            box-shadow: var(--shadow-xs);
        }

        .btn-glass:hover {
            background: #F4F8FF;
            border-color: var(--soft-blue-border);
        }

        .btn-danger {
            background: var(--danger-bg);
            color: var(--danger);
            border-color: var(--danger-border);
        }

        .btn-danger:hover {
            background: #FBD9DF;
        }

        .btn-sm {
            padding: 7px 14px;
            font-size: 12.5px;
        }

        .input, .select, .textarea {
            width: 100%;
            padding: 11px 15px;
            border-radius: 12px;
            border: 1.5px solid var(--border);
            background: var(--surface);
            color: var(--text-main);
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 500;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .input:focus, .select:focus, .textarea:focus {
            border-color: var(--bright-blue);
            box-shadow: 0 0 0 4px var(--focus-blue);
        }

        .input::placeholder, .textarea::placeholder {
            color: #8A9BB8;
        }

        .label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 6px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            border: 1px solid transparent;
            white-space: nowrap;
        }

        .badge-authorized, .badge-sent {
            background: var(--emerald-bg);
            color: var(--emerald-dark);
            border-color: var(--emerald-border);
        }

        .badge-qr, .badge-connecting, .badge-queued {
            background: var(--amber-bg);
            color: var(--amber-dark);
            border-color: var(--amber-border);
        }

        .badge-notAuthorized, .badge-failed {
            background: var(--danger-bg);
            color: var(--danger);
            border-color: var(--danger-border);
        }

        .mono {
            font-family: 'JetBrains Mono', monospace;
            font-size: 12.5px;
        }

        .alert {
            padding: 13px 18px;
            border-radius: 14px;
            margin-bottom: 18px;
            font-size: 13.5px;
            font-weight: 600;
            border: 1px solid;
            box-shadow: var(--shadow-xs);
        }

        .alert-success {
            background: var(--emerald-bg);
            border-color: var(--emerald-border);
            color: var(--emerald-dark);
        }

        .alert-error {
            background: var(--danger-bg);
            border-color: var(--danger-border);
            color: var(--danger);
        }

        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(7, 20, 58, 0.48);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 60;
            padding: 20px;
        }

        .modal-backdrop.open { display: flex; }

        .modal {
            width: 100%;
            max-width: 470px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-top: 5px solid var(--royal-blue);
            border-radius: 22px;
            padding: 26px;
            box-shadow: 0 24px 60px rgba(7, 20, 58, 0.25);
        }

        /* Hero Banner shared by Index & Show */
        .hero-banner {
            position: relative;
            overflow: hidden;
            border-radius: 22px;
            padding: 34px 38px;
            margin-bottom: 22px;
            background:
                linear-gradient(125deg, #F4FAFF 0%, #DFEEFF 32%, #6AB8FF 68%, #0E6CF0 100%);
            border: 1px solid rgba(255, 255, 255, 0.85);
            box-shadow: 0 14px 38px rgba(14, 82, 212, 0.14);
        }

        .hero-banner-waves {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }

        .hero-banner-content {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }

        .hero-kicker {
            display: inline-block;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--royal-blue);
            margin-bottom: 6px;
        }

        @media (max-width: 768px) {
            .container { padding: 0 16px; }
            .topbar-inner { height: auto; padding: 12px 0; flex-wrap: wrap; }
            .brand-name { font-size: 18px; }
            .brand-sub { font-size: 9.5px; }
            .engine-pill { padding: 6px 12px; font-size: 12px; }
            .nav-pill-btn { padding: 6px 12px; font-size: 12px; }
            .hero-banner { padding: 24px 20px; }
            .hero-banner-content { flex-direction: column; align-items: flex-start; }
        }
    </style>
    @stack('styles')
</head>
<body>
    @if (!request()->routeIs('login'))
    <header class="topbar">
        <div class="container topbar-inner">
            <a href="{{ route('instances.index') }}" class="brand">
                <span class="brand-logo-wrap">
                    <img src="{{ asset('logo.png') }}" alt="{{ config('app.name', 'XoftAPI') }} Logo" class="brand-logo">
                </span>
                <div class="brand-text">
                    <span class="brand-name">{{ config('app.name', 'XoftAPI') }}</span>
                    <span class="brand-sub">Self-Hosted WhatsApp Gateway</span>
                </div>
            </a>

            <div class="topbar-right">
                @auth
                    <div class="engine-pill {{ ($engineOnline ?? false) ? 'online' : 'offline' }}">
                        <span class="dot {{ ($engineOnline ?? false) ? 'dot-online' : 'dot-offline' }}"></span>
                        <span>WA Engine: {{ ($engineOnline ?? false) ? 'Online' : 'Offline' }}</span>
                    </div>

                    <a href="{{ route('instances.index') }}" class="nav-pill-btn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="8" y1="6" x2="21" y2="6"></line>
                            <line x1="8" y1="12" x2="21" y2="12"></line>
                            <line x1="8" y1="18" x2="21" y2="18"></line>
                            <circle cx="4" cy="6" r="1" fill="currentColor"></circle>
                            <circle cx="4" cy="12" r="1" fill="currentColor"></circle>
                            <circle cx="4" cy="18" r="1" fill="currentColor"></circle>
                        </svg>
                        <span>Instance List</span>
                    </a>

                    <div class="profile-menu" id="profileMenu">
                        <button type="button" class="profile-trigger" id="profileBtn" aria-label="Profile menu" title="{{ auth()->user()->username }}">
                            <span class="profile-avatar">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 12c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm0 2c-3.33 0-10 1.67-10 5v1.5c0 .83.67 1.5 1.5 1.5h17c.83 0 1.5-.67 1.5-1.5V19c0-3.33-6.67-5-10-5z"/>
                                </svg>
                            </span>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>
                        <div class="profile-dropdown">
                            <div class="profile-meta">
                                <div class="profile-meta-label">Signed in as</div>
                                <div class="profile-meta-name">{{ auth()->user()->username }}</div>
                            </div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm" style="width: 100%;">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                        <polyline points="16 17 21 12 16 7"></polyline>
                                        <line x1="21" y1="12" x2="9" y2="12"></line>
                                    </svg>
                                    <span>Logout</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @endauth
            </div>
        </div>
    </header>
    @endif

    <main class="{{ request()->routeIs('login') ? '' : 'main' }}">
        <div class="{{ request()->routeIs('login') ? '' : 'container' }}">
            @if (!request()->routeIs('login'))
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-error">{{ $errors->first() }}</div>
                @endif
            @endif

            @yield('content')
        </div>
    </main>

    <script>
        function copyText(text, btn) {
            const onDone = () => {
                if (!btn) return;
                const labelEl = btn.querySelector('.copy-label');
                if (labelEl) {
                    const prev = labelEl.textContent;
                    labelEl.textContent = 'Copied!';
                    setTimeout(() => labelEl.textContent = prev, 1400);
                } else {
                    const prev = btn.textContent;
                    btn.textContent = 'Copied!';
                    setTimeout(() => btn.textContent = prev, 1400);
                }
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(onDone).catch(() => fallbackCopy(text, onDone));
            } else {
                fallbackCopy(text, onDone);
            }
        }

        function fallbackCopy(text, cb) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); cb(); } catch {}
            document.body.removeChild(ta);
        }

        const profileMenu = document.getElementById('profileMenu');
        const profileBtn = document.getElementById('profileBtn');
        if (profileMenu && profileBtn) {
            profileBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                profileMenu.classList.toggle('open');
            });
            document.addEventListener('click', (e) => {
                if (!profileMenu.contains(e.target)) {
                    profileMenu.classList.remove('open');
                }
            });
        }
    </script>
    @stack('scripts')
</body>
</html>
