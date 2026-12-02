<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <script>document.documentElement.dataset.theme = localStorage.getItem('theme') || 'light';</script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<div class="auth">
    <section class="auth-art">
        <x-logo />

        <div>
            <h2>Every rig, every pool, <em>under your control.</em></h2>
            <x-rig-art />
        </div>

        <ul class="auth-points">
            <li><x-icon name="shield-check" /> TOTP two-factor login</li>
            <li><x-icon name="history" /> Audit trail for every pool change</li>
            <li><x-icon name="lock" /> Stratum TCP & SSL validated</li>
            <li><x-icon name="activity" /> Rate-limited, abuse-resistant API</li>
        </ul>
    </section>

    <section class="auth-form" style="position: relative">
        <button type="button" class="icon-btn theme-toggle auth-theme" data-theme-toggle aria-label="Switch light / dark theme">
            <x-icon name="moon" class="sun" /><x-icon name="sun" class="moon" />
        </button>
        <div class="auth-card rise">
            @if (session('status'))
                <div class="secret" role="status" style="margin-bottom: 22px; border-style: solid">
                    <x-icon name="info" class="muted" />
                    <span class="small" style="flex: 1">{{ session('status') }}</span>
                </div>
            @endif
            @yield('content')
        </div>
    </section>
</div>
</body>
</html>
