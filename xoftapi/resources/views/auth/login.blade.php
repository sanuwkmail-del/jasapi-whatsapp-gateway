@extends('layouts.app')

@section('title', config('app.name', 'XoftAPI') . ' — Sign In')

@push('styles')
<style>
    .login-shell {
        min-height: 100vh;
        display: grid;
        place-items: center;
        padding: 32px 18px;
        position: relative;
        overflow: hidden;
        background:
            linear-gradient(135deg, #EEF5FF 0%, #D9ECFF 42%, #8BC8FF 78%, #1873EE 100%);
    }

    .login-waves {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 0;
    }

    .login-card {
        position: relative;
        z-index: 1;
        width: 100%;
        max-width: 440px;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(18px);
        border: 1px solid rgba(255, 255, 255, 0.9);
        border-radius: 26px;
        padding: 38px 34px 34px;
        box-shadow: 0 24px 60px rgba(10, 42, 118, 0.18);
        overflow: hidden;
    }

    .login-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 6px;
        background: linear-gradient(90deg, #4349F5 0%, #1672F0 52%, #00C48C 100%);
    }

    .login-brand {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 24px;
        padding-bottom: 20px;
        border-bottom: 1px solid var(--border);
    }

    .login-logo {
        width: 54px;
        height: 54px;
        object-fit: contain;
        filter: drop-shadow(0 6px 14px rgba(18, 86, 212, 0.18));
        flex-shrink: 0;
    }

    .login-brand-name {
        font-size: 24px;
        font-weight: 800;
        letter-spacing: -0.025em;
        color: var(--navy);
        line-height: 1.1;
    }

    .login-brand-sub {
        font-size: 11px;
        font-weight: 700;
        color: var(--text-muted);
        letter-spacing: 0.06em;
        text-transform: uppercase;
        margin-top: 3px;
    }

    .login-title {
        font-size: 22px;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: var(--navy);
        line-height: 1.25;
    }

    .login-sub {
        margin-top: 6px;
        margin-bottom: 22px;
        font-size: 13.5px;
        color: var(--text-muted);
    }

    .input-icon-wrap {
        position: relative;
    }

    .input-icon-wrap svg {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #7086AC;
        pointer-events: none;
    }

    .input-icon-wrap .input {
        padding-left: 42px;
        border-radius: 14px;
        background: #F8FBFF;
    }

    .input-icon-wrap .input:focus {
        background: #FFFFFF;
    }

    .remember-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 4px 0 20px;
        font-size: 13px;
        font-weight: 600;
        color: var(--text-muted);
        cursor: pointer;
    }

    .remember-row input {
        accent-color: var(--royal-blue);
        width: 15px;
        height: 15px;
    }

    .login-btn {
        width: 100%;
        padding: 13px 20px;
        font-size: 14.5px;
        border-radius: 14px;
        background: linear-gradient(135deg, #104BC2 0%, #092C78 100%);
        color: #FFFFFF;
        box-shadow: 0 10px 24px rgba(14, 65, 168, 0.28);
    }

    .login-btn:hover {
        background: linear-gradient(135deg, #1558DE 0%, #0B3691 100%);
        transform: translateY(-1px);
    }

    .login-foot {
        margin-top: 20px;
        text-align: center;
        font-size: 12px;
        font-weight: 600;
        color: #768AAE;
    }
</style>
@endpush

@section('content')
    <div class="login-shell">
        <svg class="login-waves" viewBox="0 0 1440 900" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0,620 C260,510 520,720 820,580 C1120,440 1280,220 1440,180 L1440,900 L0,900 Z" fill="rgba(255,255,255,0.22)"/>
            <path d="M0,700 C320,600 580,800 940,650 C1180,550 1320,430 1440,390 L1440,900 L0,900 Z" fill="rgba(18,116,242,0.18)"/>
            <circle cx="1260" cy="140" r="190" fill="rgba(0,196,140,0.16)"/>
            <circle cx="180" cy="130" r="140" fill="rgba(255,255,255,0.38)"/>
        </svg>

        <div class="login-card">
            <div class="login-brand">
                <img src="{{ asset('logo.png') }}" alt="{{ config('app.name', 'XoftAPI') }} Logo" class="login-logo">
                <div>
                    <div class="login-brand-name">{{ config('app.name', 'XoftAPI') }}</div>
                    <div class="login-brand-sub">Self-Hosted WhatsApp Gateway</div>
                </div>
            </div>

            <div class="hero-kicker">Gateway Access</div>
            <h1 class="login-title">Sign in to your console</h1>
            <p class="login-sub">
                Manage WhatsApp instances, QR device links, and API credentials.
            </p>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.post') }}">
                @csrf
                <div style="margin-bottom: 16px;">
                    <label class="label" for="username">Username</label>
                    <div class="input-icon-wrap">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <input
                            id="username"
                            type="text"
                            name="username"
                            class="input"
                            value="{{ old('username') }}"
                            placeholder="Enter username"
                            required
                            autofocus
                        >
                    </div>
                </div>

                <div style="margin-bottom: 14px;">
                    <label class="label" for="password">Password</label>
                    <div class="input-icon-wrap">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="input"
                            placeholder="Enter password"
                            required
                        >
                    </div>
                </div>

                <label class="remember-row">
                    <!-- <input type="checkbox" name="remember" value="1"> -->
                    <!-- <span>Keep me signed in</span> -->
                </label>

                <button type="submit" class="btn login-btn">
                    <span>Sign In</span>
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </button>
            </form>

            <div class="login-foot">
                Secured Multi-Instance WhatsApp API Console
            </div>
        </div>
    </div>
@endsection
