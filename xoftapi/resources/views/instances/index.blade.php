@extends('layouts.app')

@section('title', config('app.name', 'XoftAPI') . ' — Instance List')

@push('styles')
<style>
    .hero-console-left {
        max-width: 590px;
    }

    .hero-console-title {
        font-size: clamp(28px, 3.4vw, 40px);
        font-weight: 800;
        letter-spacing: -0.03em;
        color: #071949;
        line-height: 1.12;
    }

    .hero-console-subtitle {
        font-size: clamp(19px, 2.2vw, 26px);
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #0F52CE;
        margin-top: 6px;
        line-height: 1.2;
    }

    .hero-console-desc {
        margin-top: 14px;
        font-size: 14.5px;
        font-weight: 500;
        color: #1A2F5C;
        max-width: 490px;
        line-height: 1.5;
    }

    .hero-console-right {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 18px;
        flex-shrink: 0;
        padding-right: 12px;
    }

    .hero-wa-badge {
        width: 82px;
        height: 82px;
        filter: drop-shadow(0 12px 24px rgba(5, 68, 178, 0.25));
    }

    .btn-hero-create {
        padding: 13px 26px;
        border-radius: 999px;
        background: linear-gradient(135deg, #0D358C 0%, #071E59 100%);
        color: #FFFFFF;
        border: 1.5px solid rgba(255, 255, 255, 0.65);
        font-size: 14.5px;
        font-weight: 700;
        box-shadow: 0 10px 26px rgba(7, 30, 89, 0.32);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }

    .btn-hero-create:hover {
        transform: translateY(-2px);
        box-shadow: 0 14px 32px rgba(7, 30, 89, 0.42);
    }

    /* 4 Pastel KPI Cards with sweeping bottom ribbon */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 18px;
        margin-bottom: 22px;
    }

    .stat-card {
        position: relative;
        overflow: hidden;
        border-radius: 20px;
        padding: 18px 18px 22px;
        display: flex;
        align-items: center;
        gap: 14px;
        border: 1.5px solid transparent;
        box-shadow: 0 10px 26px rgba(14, 48, 118, 0.08);
        transition: transform 0.18s ease, box-shadow 0.18s ease;
        min-height: 122px;
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 14px 30px rgba(14, 48, 118, 0.13);
    }

    .stat-card-wave {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        width: 100%;
        height: 44px;
        pointer-events: none;
        z-index: 0;
    }

    .stat-card-blue {
        background: linear-gradient(155deg, #FFFFFF 22%, #EDF5FF 76%, #DCEBFF 100%);
        border-color: #C7DEFF;
    }
    .stat-card-green {
        background: linear-gradient(155deg, #FFFFFF 22%, #E9FBF3 76%, #D3F6E6 100%);
        border-color: #B4ECD4;
    }
    .stat-card-orange {
        background: linear-gradient(155deg, #FFFFFF 22%, #FFF3E5 76%, #FFE3C6 100%);
        border-color: #FBD3AB;
    }
    .stat-card-purple {
        background: linear-gradient(155deg, #FFFFFF 22%, #F3EFFF 76%, #E5DCFE 100%);
        border-color: #D2C4FA;
    }

    .stat-icon {
        position: relative;
        z-index: 1;
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .stat-card-blue .stat-icon {
        background: linear-gradient(145deg, #D9EBFF 0%, #BBD9FF 100%);
        color: #0D4AC6;
    }
    .stat-card-green .stat-icon {
        background: linear-gradient(145deg, #CCF5E4 0%, #9EE9C9 100%);
        color: #05694B;
    }
    .stat-card-orange .stat-icon {
        background: linear-gradient(145deg, #FFE4C7 0%, #FFC992 100%);
        color: #BD4D00;
    }
    .stat-card-purple .stat-icon {
        background: linear-gradient(145deg, #E2D9FF 0%, #C7B6FD 100%);
        color: #461FB3;
    }

    .stat-body {
        position: relative;
        z-index: 1;
        flex: 1;
        min-width: 0;
    }

    .stat-num {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .stat-card-blue .stat-num { color: #1659CE; }
    .stat-card-green .stat-num { color: #06825D; }
    .stat-card-orange .stat-num { color: #CE5809; }
    .stat-card-purple .stat-num { color: #532BC2; }

    .stat-label {
        font-size: 13.5px;
        font-weight: 700;
        color: #0C1F4A;
        margin-top: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .stat-value {
        font-size: 36px;
        font-weight: 800;
        line-height: 1.05;
        margin-top: 4px;
        color: #071949;
        letter-spacing: -0.03em;
    }

    .stat-arrow {
        position: relative;
        z-index: 1;
        align-self: flex-end;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        flex-shrink: 0;
        transition: transform 0.15s ease;
    }

    .stat-card:hover .stat-arrow { transform: translateX(3px); }

    .stat-card-blue .stat-arrow { background: #CFE4FF; color: #0D4AC6; }
    .stat-card-green .stat-arrow { background: #C2F2DD; color: #05694B; }
    .stat-card-orange .stat-arrow { background: #FFDAB2; color: #BD4D00; }
    .stat-card-purple .stat-arrow { background: #D9CCFE; color: #461FB3; }

    /* Search & Filter Bar */
    .filter-bar {
        display: flex;
        gap: 12px;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        margin-bottom: 22px;
        padding: 12px 18px;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 18px;
        box-shadow: var(--shadow-sm);
    }

    .filter-inputs {
        display: flex;
        gap: 12px;
        align-items: center;
        flex: 1;
        min-width: 260px;
        flex-wrap: wrap;
    }

    .search-field {
        position: relative;
        flex: 1;
        min-width: 220px;
        max-width: 400px;
    }

    .search-field svg {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #16336B;
        pointer-events: none;
    }

    .search-field .input {
        padding-left: 42px;
        border-radius: 999px;
        background: #F9FBFF;
        height: 42px;
    }

    .filter-select {
        width: auto;
        min-width: 175px;
        height: 42px;
        border-radius: 999px;
        padding: 0 36px 0 16px;
        font-weight: 700;
        color: var(--navy);
        background-color: #FFFFFF;
        cursor: pointer;
    }

    .filter-submit {
        height: 42px;
        padding: 0 22px;
        border-radius: 999px;
        background: linear-gradient(135deg, #0D358C 0%, #071E59 100%);
        color: #FFFFFF;
        font-weight: 700;
        box-shadow: 0 6px 16px rgba(7, 30, 89, 0.24);
    }

    .filter-submit:hover {
        background: linear-gradient(135deg, #1246B0 0%, #0A2875 100%);
        transform: translateY(-1px);
    }

    .filter-count {
        font-size: 13.5px;
        font-weight: 800;
        color: var(--navy);
        white-space: nowrap;
        padding-left: 6px;
    }

    /* Colorful Top-Accent Instance Cards */
    .instance-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 20px;
    }

    .instance-card {
        --accent: #186AE6;
        --accent-grad: linear-gradient(90deg, #1060EA 0%, #2CB5FA 100%);
        --accent-soft: #E8F2FF;
        --accent-soft-border: #C4DDFF;
        --accent-text: #0A3A9C;
        --accent-btn: linear-gradient(135deg, #0E41A8 0%, #082972 100%);
        --accent-btn-hover: linear-gradient(135deg, #1350C7 0%, #0B358F 100%);
        --accent-shadow: rgba(24, 106, 230, 0.14);

        position: relative;
        overflow: hidden;
        background: #FFFFFF;
        border: 1.5px solid var(--accent-soft-border);
        border-radius: 20px;
        box-shadow: 0 10px 26px var(--accent-shadow);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }

    .instance-card::before {
        content: "";
        display: block;
        height: 5px;
        width: 100%;
        background: var(--accent-grad);
    }

    .instance-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 16px 34px var(--accent-shadow);
    }

    .instance-card.theme-green {
        --accent: #07A674;
        --accent-grad: linear-gradient(90deg, #069E6E 0%, #37E0A5 100%);
        --accent-soft: #E3F9F0;
        --accent-soft-border: #B2EBD3;
        --accent-text: #04684B;
        --accent-btn: linear-gradient(135deg, #066C52 0%, #04503C 100%);
        --accent-btn-hover: linear-gradient(135deg, #088263 0%, #056149 100%);
        --accent-shadow: rgba(6, 166, 116, 0.14);
    }

    .instance-card.theme-purple {
        --accent: #6334DA;
        --accent-grad: linear-gradient(90deg, #5A2ED2 0%, #9E7BFF 100%);
        --accent-soft: #EFEAFF;
        --accent-soft-border: #D4C5FC;
        --accent-text: #3A1996;
        --accent-btn: linear-gradient(135deg, #3C1E9D 0%, #25106E 100%);
        --accent-btn-hover: linear-gradient(135deg, #4B27BA 0%, #2F158A 100%);
        --accent-shadow: rgba(99, 52, 218, 0.15);
    }

    .instance-card-head {
        padding: 16px 20px 12px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        border-bottom: 1px solid #EEF2F8;
    }

    .instance-name {
        font-size: 19px;
        font-weight: 800;
        color: #071949;
        letter-spacing: -0.02em;
        line-height: 1.2;
        display: block;
        transition: color 0.15s ease;
    }

    .instance-name:hover {
        color: var(--accent);
    }

    .instance-id {
        font-size: 12.5px;
        font-weight: 600;
        color: #556A90;
        margin-top: 3px;
    }

    .head-actions {
        display: flex;
        align-items: center;
        gap: 7px;
        flex-shrink: 0;
    }

    .icon-del-btn {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: 1px solid transparent;
        background: transparent;
        color: #899BB8;
        display: grid;
        place-items: center;
        cursor: pointer;
        transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }

    .icon-del-btn:hover {
        background: var(--danger-bg);
        border-color: var(--danger-border);
        color: var(--danger);
    }

    .instance-card-body {
        padding: 12px 20px 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .kv-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        font-size: 13.5px;
        padding-bottom: 9px;
        border-bottom: 1px solid #F1F4FA;
    }

    .kv-row:last-child {
        padding-bottom: 0;
        border-bottom: none;
    }

    .kv-label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #53688F;
        font-size: 13px;
        font-weight: 600;
        flex-shrink: 0;
    }

    .kv-label svg {
        color: var(--accent);
        flex-shrink: 0;
    }

    .kv-val {
        font-weight: 800;
        color: #071949;
        font-size: 13.5px;
        text-align: right;
    }

    .token-box {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--accent-soft);
        border: 1px solid var(--accent-soft-border);
        padding: 4px 6px 4px 12px;
        border-radius: 999px;
        max-width: 100%;
    }

    .token-preview {
        color: var(--accent-text);
        font-weight: 600;
        font-size: 12px;
        letter-spacing: -0.01em;
    }

    .token-mini-copy {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid var(--accent-soft-border);
        color: var(--navy);
        border-radius: 999px;
        padding: 3px 9px;
        font-size: 11.5px;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        transition: background 0.15s ease;
    }

    .token-mini-copy:hover {
        background: #FFFFFF;
    }

    .instance-card-foot {
        padding: 12px 18px 16px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .card-btn-soft {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 10px 14px;
        border-radius: 999px;
        background: var(--accent-soft);
        border: 1px solid var(--accent-soft-border);
        color: var(--accent-text);
        font-size: 13px;
        font-weight: 800;
        font-family: inherit;
        cursor: pointer;
        transition: filter 0.15s ease, transform 0.15s ease;
        white-space: nowrap;
    }

    .card-btn-soft:hover {
        filter: brightness(0.96);
        transform: translateY(-1px);
    }

    .card-btn-solid {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 10px 14px;
        border-radius: 999px;
        background: var(--accent-btn);
        border: none;
        color: #FFFFFF;
        font-size: 13px;
        font-weight: 800;
        font-family: inherit;
        cursor: pointer;
        box-shadow: 0 6px 14px var(--accent-shadow);
        transition: background 0.15s ease, transform 0.15s ease;
        white-space: nowrap;
    }

    .card-btn-solid:hover {
        background: var(--accent-btn-hover);
        transform: translateY(-1px);
    }

    .empty-state {
        text-align: center;
        padding: 60px 24px;
        background: var(--surface);
        border: 1.5px dashed #BDD5FA;
        border-radius: 22px;
        box-shadow: var(--shadow-sm);
    }

    .empty-icon {
        width: 68px;
        height: 68px;
        margin: 0 auto 16px;
        border-radius: 20px;
        background: var(--soft-blue-bg);
        color: var(--royal-blue);
        display: grid;
        place-items: center;
    }

    .empty-state h3 {
        font-size: 20px;
        font-weight: 800;
        color: var(--navy);
        margin-bottom: 8px;
    }

    .empty-state p {
        color: var(--text-muted);
        font-size: 14px;
        margin-bottom: 22px;
        max-width: 440px;
        margin-left: auto;
        margin-right: auto;
    }

    @media (max-width: 1080px) {
        .stats-grid { grid-template-columns: repeat(2, 1fr); }
    }

    @media (max-width: 768px) {
        .hero-console-right { flex-direction: row; padding-right: 0; }
        .hero-wa-badge { width: 56px; height: 56px; }
    }

    @media (max-width: 580px) {
        .stats-grid { grid-template-columns: 1fr; }
        .instance-grid { grid-template-columns: 1fr; }
        .instance-card-foot { grid-template-columns: 1fr; }
        .filter-select { width: 100%; }
        .search-field { max-width: 100%; }
    }
</style>
@endpush

@section('content')
    <div class="hero-banner">
        <svg class="hero-banner-waves" viewBox="0 0 1200 260" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="waveA" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#38B6FF" stop-opacity="0.32"/>
                    <stop offset="100%" stop-color="#0D62E8" stop-opacity="0.65"/>
                </linearGradient>
                <linearGradient id="waveB" x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.58"/>
                    <stop offset="55%" stop-color="#A8DBFF" stop-opacity="0.3"/>
                    <stop offset="100%" stop-color="#0E88F2" stop-opacity="0.45"/>
                </linearGradient>
                <pattern id="dotGrid" x="0" y="0" width="18" height="18" patternUnits="userSpaceOnUse">
                    <circle cx="3" cy="3" r="2.1" fill="#7CC8FF" fill-opacity="0.45"/>
                </pattern>
            </defs>
            <path d="M0,210 C180,145 360,255 590,150 C790,60 980,110 1200,15 L1200,260 L0,260 Z" fill="url(#waveA)"/>
            <path d="M0,120 C240,20 430,205 680,105 C900,18 1040,120 1200,55 L1200,0 L0,0 Z" fill="url(#waveB)"/>
            <path d="M360,260 C560,185 780,220 1200,90 L1200,260 Z" fill="rgba(255,255,255,0.22)"/>
            <rect x="975" y="18" width="90" height="72" fill="url(#dotGrid)"/>
        </svg>

        <div class="hero-banner-content">
            <div class="hero-console-left">
                <h1 class="hero-console-title">{{ config('app.name', 'XoftAPI') }} Console</h1>
                <div class="hero-console-subtitle">WhatsApp Gateway Management</div>
                <p class="hero-console-desc">
                    Connect your WhatsApp accounts via QR, manage instance tokens, and dispatch messages reliably.
                </p>
            </div>

            <div class="hero-console-right">
                <svg class="hero-wa-badge" viewBox="0 0 96 96" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M48 6C24.8 6 6 24.4 6 47.2c0 8.5 2.6 16.4 7.1 23L8 90l20.7-5.3c6.1 3.3 12.6 5 19.3 5 23.2 0 42-18.4 42-41.2S71.2 6 48 6z" fill="#FFFFFF"/>
                    <path d="M48 12.5c-19.6 0-35.5 15.5-35.5 34.7 0 7.5 2.5 14.5 6.8 20.2l-4.5 13.7 14.4-4.2c5.4 3.4 11.9 5.3 18.8 5.3 19.6 0 35.5-15.5 35.5-34.7S67.6 12.5 48 12.5z" fill="#18C159"/>
                    <path d="M38.2 31.3c-.8-1.8-1.7-1.9-2.5-1.9h-2.1c-.8 0-2 .3-3 1.4-1 1.1-4 3.9-4 9.5s4.1 11 4.7 11.7c.6.8 7.9 12.6 19.5 17.2 9.6 3.8 11.6 3 13.7 2.8 2.1-.2 6.7-2.7 7.6-5.4.9-2.6.9-4.9.7-5.4-.3-.5-1-.8-2.1-1.3s-6.7-3.3-7.7-3.7c-1-.4-1.8-.6-2.5.6-.8 1.1-2.9 3.7-3.6 4.4-.7.8-1.3.8-2.4.3-1.1-.6-4.7-1.7-8.9-5.5-3.3-2.9-5.5-6.6-6.2-7.7-.6-1.1-.1-1.7.5-2.3.5-.5 1.1-1.3 1.7-2 .6-.7.8-1.1 1.1-1.9.4-.8.2-1.4-.1-2-.3-.5-2.5-6.1-3.5-8.3z" fill="#FFFFFF"/>
                </svg>

                <button type="button" class="btn-hero-create" onclick="document.getElementById('createModal').classList.add('open')">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>Create Instance</span>
                </button>
            </div>
        </div>
    </div>

    @if (!$engineOnline)
        <div class="alert alert-error">
            WhatsApp Baileys Engine (<span class="mono">{{ config('xoftapi.engine_url') }}</span>) is currently offline or unreachable.
            @if (!empty($engineError))
                <div class="mono" style="margin-top:6px; font-size:12px; opacity:0.9;">Reason: {{ $engineError }}</div>
            @endif
        </div>
    @endif

    <div class="stats-grid">
        <a href="{{ route('instances.index') }}" class="stat-card stat-card-blue">
            <svg class="stat-card-wave" viewBox="0 0 300 44" preserveAspectRatio="none">
                <path d="M0,26 C70,40 160,6 300,24 L300,44 L0,44 Z" fill="#4BA3FF" fill-opacity="0.55"/>
                <path d="M0,34 C100,46 190,18 300,32 L300,44 L0,44 Z" fill="#1F7AE8" fill-opacity="0.6"/>
            </svg>
            <div class="stat-icon">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                </svg>
            </div>
            <div class="stat-body">
                <div class="stat-num">01 / Total</div>
                <div class="stat-label">Registered Instances</div>
                <div class="stat-value">{{ $instances->count() }}</div>
            </div>
            <span class="stat-arrow">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </span>
        </a>

        <a href="{{ route('instances.index', ['status' => 'authorized']) }}" class="stat-card stat-card-green">
            <svg class="stat-card-wave" viewBox="0 0 300 44" preserveAspectRatio="none">
                <path d="M0,26 C80,42 170,8 300,26 L300,44 L0,44 Z" fill="#46DFA9" fill-opacity="0.58"/>
                <path d="M0,34 C110,46 210,16 300,32 L300,44 L0,44 Z" fill="#0BB57D" fill-opacity="0.62"/>
            </svg>
            <div class="stat-icon">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M21 3H3c-1.1 0-2 .9-2 2v11c0 1.1.9 2 2 2h7v2H8v2h8v-2h-2v-2h7c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-1 13H4V6h16v10z"/>
                </svg>
            </div>
            <div class="stat-body">
                <div class="stat-num">02 / Online</div>
                <div class="stat-label">Authorized Devices</div>
                <div class="stat-value">{{ $instances->where('status', 'authorized')->count() }}</div>
            </div>
            <span class="stat-arrow">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </span>
        </a>

        <a href="{{ route('instances.index', ['status' => 'notAuthorized']) }}" class="stat-card stat-card-orange">
            <svg class="stat-card-wave" viewBox="0 0 300 44" preserveAspectRatio="none">
                <path d="M0,26 C75,40 165,8 300,25 L300,44 L0,44 Z" fill="#FFBC7A" fill-opacity="0.65"/>
                <path d="M0,34 C105,46 195,18 300,32 L300,44 L0,44 Z" fill="#F28B34" fill-opacity="0.58"/>
            </svg>
            <div class="stat-icon">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <polyline points="12 7 12 12 15.5 14"></polyline>
                </svg>
            </div>
            <div class="stat-body">
                <div class="stat-num">03 / Pending</div>
                <div class="stat-label">Awaiting QR Scan</div>
                <div class="stat-value">{{ $instances->whereIn('status', ['notAuthorized', 'qr', 'connecting'])->count() }}</div>
            </div>
            <span class="stat-arrow">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </span>
        </a>

        <a href="#instancesGrid" class="stat-card stat-card-purple">
            <svg class="stat-card-wave" viewBox="0 0 300 44" preserveAspectRatio="none">
                <path d="M0,26 C78,40 168,8 300,25 L300,44 L0,44 Z" fill="#AE95FF" fill-opacity="0.62"/>
                <path d="M0,34 C108,46 198,18 300,32 L300,44 L0,44 Z" fill="#7C52EC" fill-opacity="0.6"/>
            </svg>
            <div class="stat-icon">
                <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="22" y1="2" x2="11" y2="13"></line>
                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                </svg>
            </div>
            <div class="stat-body">
                <div class="stat-num">04 / Today</div>
                <div class="stat-label">Messages Dispatched</div>
                <div class="stat-value">{{ $instances->sum(fn($i) => $i->sentTodayCount()) }}</div>
            </div>
            <span class="stat-arrow">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </span>
        </a>
    </div>

    <form method="GET" action="{{ route('instances.index') }}" class="filter-bar">
        <div class="filter-inputs">
            <div class="search-field">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="search" value="{{ $search }}" class="input" placeholder="Search by Instance ID, name, or phone...">
            </div>

            <select name="status" class="select filter-select" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="authorized" @selected($statusFilter === 'authorized')>Authorized</option>
                <option value="notAuthorized" @selected($statusFilter === 'notAuthorized')>Not Authorized</option>
                <option value="qr" @selected($statusFilter === 'qr')>QR Ready</option>
            </select>

            <button type="submit" class="btn filter-submit">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                </svg>
                <span>Filter</span>
            </button>
        </div>

        <div class="filter-count">
            Showing {{ $instances->count() }} instance(s)
        </div>
    </form>

    @if ($instances->isEmpty())
        <div class="empty-state" id="instancesGrid">
            <div class="empty-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
            </div>
            <h3>No WhatsApp instances found</h3>
            <p>Create your first {{ config('app.name', 'XoftAPI') }} instance to generate an API token and link your WhatsApp account.</p>
            <button type="button" class="btn btn-primary" onclick="document.getElementById('createModal').classList.add('open')">
                + Create First Instance
            </button>
        </div>
    @else
        @php
            $cardThemes = ['theme-blue', 'theme-green', 'theme-purple'];
        @endphp
        <div class="instance-grid" id="instancesGrid">
            @foreach ($instances as $instance)
                <div class="instance-card {{ $cardThemes[$loop->index % 3] }}">
                    <div class="instance-card-head">
                        <div style="min-width: 0;">
                            <a href="{{ route('instances.show', $instance) }}" class="instance-name">
                                {{ $instance->name }}
                            </a>
                            <div class="instance-id mono">#{{ $instance->instance_code }}</div>
                        </div>

                        <div class="head-actions">
                            <span class="badge badge-{{ $instance->status }}">
                                <span class="dot {{ $instance->status === 'authorized' ? 'dot-online' : ($instance->status === 'notAuthorized' ? 'dot-offline' : 'dot-warn') }}"></span>
                                {{ $instance->status }}
                            </span>
                            <form method="POST" action="{{ route('instances.destroy', $instance) }}" onsubmit="return confirm('Delete instance #{{ $instance->instance_code }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="icon-del-btn" title="Delete instance" aria-label="Delete instance #{{ $instance->instance_code }}">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="3 6 5 6 21 6"></polyline>
                                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                        <path d="M10 11v6"></path>
                                        <path d="M14 11v6"></path>
                                        <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="instance-card-body">
                        <div class="kv-row">
                            <span class="kv-label">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.01-.24c1.12.37 2.33.57 3.58.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1.02l-2.2 2.2z"/>
                                </svg>
                                <span>Linked Phone</span>
                            </span>
                            <span class="kv-val mono">{{ $instance->phone_number ? '+' . $instance->phone_number : 'Not linked' }}</span>
                        </div>

                        <div class="kv-row">
                            <span class="kv-label">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
                                    <rect x="4" y="12" width="4" height="8" rx="1"></rect>
                                    <rect x="10" y="6" width="4" height="14" rx="1"></rect>
                                    <rect x="16" y="9" width="4" height="11" rx="1"></rect>
                                </svg>
                                <span>Daily Usage</span>
                            </span>
                            <span class="kv-val mono">{{ $instance->sentTodayCount() }} / {{ $instance->daily_limit }}</span>
                        </div>

                        <div class="kv-row">
                            <span class="kv-label">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path>
                                </svg>
                                <span>API Token</span>
                            </span>
                            <div class="token-box">
                                <span class="mono token-preview">{{ substr($instance->api_token, 0, 12) }}...</span>
                                <button type="button" class="token-mini-copy" onclick="copyText('{{ $instance->api_token }}', this)">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                    </svg>
                                    <span class="copy-label">Copy</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="instance-card-foot">
                        <a href="{{ route('instances.show', $instance) }}" class="card-btn-soft">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
                                <rect x="4" y="11" width="3.5" height="9" rx="1"></rect>
                                <rect x="10.25" y="5" width="3.5" height="15" rx="1"></rect>
                                <rect x="16.5" y="8" width="3.5" height="12" rx="1"></rect>
                            </svg>
                            <span>{{ $instance->status === 'authorized' ? 'Open Console' : 'Scan QR / Connect' }}</span>
                        </a>

                        <button type="button" class="card-btn-solid" onclick="copyText('{{ $instance->api_token }}', this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                            </svg>
                            <span class="copy-label">Copy Token</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div id="createModal" class="modal-backdrop" onclick="if(event.target===this)this.classList.remove('open')">
        <div class="modal">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; padding-bottom:12px; border-bottom:1px solid var(--border);">
                <h2 style="font-size:19px; font-weight:800; color:var(--navy);">Create New Instance</h2>
                <button type="button" class="btn btn-glass btn-sm" onclick="document.getElementById('createModal').classList.remove('open')">✕</button>
            </div>
            <form method="POST" action="{{ route('instances.store') }}">
                @csrf
                <div style="margin-bottom:14px;">
                    <label class="label">Instance Name</label>
                    <input type="text" name="name" class="input" placeholder="e.g., Sales WhatsApp #1" required>
                </div>
                <div style="margin-bottom:22px;">
                    <label class="label">Daily Safe Send Limit</label>
                    <input type="number" name="daily_limit" class="input" value="200" min="1" max="5000">
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn btn-glass" onclick="document.getElementById('createModal').classList.remove('open')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Instance</button>
                </div>
            </form>
        </div>
    </div>
@endsection
