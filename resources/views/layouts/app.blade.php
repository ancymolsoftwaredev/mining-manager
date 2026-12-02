@php
    $user = auth()->user();
    $firstName = \Illuminate\Support\Str::before($user->name, ' ');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <script>document.documentElement.dataset.theme = localStorage.getItem('theme') || 'light';</script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<div class="app">
    <aside class="sidebar" aria-label="Main navigation">
        <a href="{{ route('dashboard') }}"><x-logo /></a>

        <div class="nav-label">Overview</div>
        <nav class="nav">
            <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>
                <x-icon name="home" /> Dashboard
            </a>
            <a href="{{ route('miners.index') }}" @class(['active' => request()->routeIs('miners.*')])>
                <x-icon name="cpu" /> My Miners
                <span class="pill">{{ $user->miners()->count() }}</span>
            </a>
            <a href="{{ route('audit-logs.index') }}" @class(['active' => request()->routeIs('audit-logs.*')])>
                <x-icon name="history" /> Audit Logs
            </a>
        </nav>

        <div class="nav-label">Account</div>
        <nav class="nav">
            <a href="{{ route('profile.edit') }}" @class(['active' => request()->routeIs('profile.*')])>
                <x-icon name="user" /> Profile
            </a>
            <a href="{{ route('two-factor.show') }}" @class(['active' => request()->routeIs('two-factor.*')])>
                <x-icon name="shield" /> Security
                @unless ($user->hasTwoFactorEnabled())<span class="pill">!</span>@endunless
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"><x-icon name="logout" /> Log out</button>
            </form>
        </nav>

        <div class="sidebar-card">
            @if ($user->hasTwoFactorEnabled())
                <h3><x-icon name="shield-check" /> Account protected</h3>
                <p>Two-factor authentication is on. Every pool change is logged.</p>
                <a href="{{ route('audit-logs.index') }}" class="btn btn-outline btn-sm">View audit trail</a>
            @else
                <h3><x-icon name="sparkles" /> Secure your rigs</h3>
                <p>Turn on 2FA so a stolen password can't redirect your hashrate.</p>
                <a href="{{ route('two-factor.show') }}" class="btn btn-primary btn-sm">Enable 2FA</a>
            @endif
        </div>
        <div class="sidebar-foot">Secure · Monitor · Manage</div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn menu-btn" data-nav-toggle aria-label="Open menu"><x-icon name="menu" /></button>

            <form class="search" method="GET" action="{{ route('miners.index') }}" role="search">
                <x-icon name="search" />
                <label for="global-search" class="sr-only">Search miners</label>
                <input id="global-search" name="q" value="{{ request()->routeIs('miners.index') ? request('q') : '' }}" placeholder="Search miners, pool URL, IP or worker…" autocomplete="off">
                <kbd>⌘ K</kbd>
            </form>

            <div class="topbar-actions">
                <button type="button" class="icon-btn theme-toggle" data-theme-toggle aria-label="Switch light / dark theme" title="Switch theme">
                    <x-icon name="moon" class="sun" /><x-icon name="sun" class="moon" />
                </button>

                <details class="dropdown">
                    <summary class="icon-btn" aria-label="Notifications">
                        <x-icon name="bell" />
                        @if ($unreadCount > 0)<span class="dot">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>@endif
                    </summary>
                    <div class="dropdown-panel wide">
                        <div class="dropdown-head">
                            <h3>Recent changes</h3>
                            <span class="badge">{{ $unreadCount }} in 24h</span>
                        </div>
                        @forelse ($notifications as $note)
                            <a class="dropdown-item" href="{{ $note->miner ? route('miners.show', $note->miner_id) : route('audit-logs.index') }}">
                                <span class="tl-icon tint-gold" style="width:32px;height:32px"><x-icon name="{{ $note->field === 'pool_url' ? 'globe' : 'edit' }}" size="15" /></span>
                                <span class="tl-body">
                                    <strong>{{ $note->old_value === null ? 'Miner added' : $note->label().' changed' }}</strong>
                                    <span>{{ $note->miner?->name ?? 'Deleted miner' }} · {{ $note->created_at->diffForHumans() }}</span>
                                </span>
                            </a>
                        @empty
                            <p class="muted small" style="padding: 14px 10px">Nothing yet. Changes to your miners will show up here.</p>
                        @endforelse
                        <a class="dropdown-foot" href="{{ route('audit-logs.index') }}">View full audit log →</a>
                    </div>
                </details>

                <details class="dropdown">
                    <summary class="user-chip">
                        <span class="avatar-wrap">
                            @if ($user->avatar_path)
                                <img class="avatar" src="{{ route('profile.avatar') }}?v={{ md5($user->avatar_path) }}" alt="">
                            @else
                                <span class="avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                            @endif
                            <span class="online"></span>
                        </span>
                        <span class="who"><strong>{{ $user->name }}</strong><span>{{ $user->email }}</span></span>
                        <x-icon name="chevron-down" size="16" class="muted" />
                    </summary>
                    <div class="dropdown-panel">
                        <a class="dropdown-item" href="{{ route('profile.edit') }}"><x-icon name="user" /> Profile</a>
                        <a class="dropdown-item" href="{{ route('two-factor.show') }}"><x-icon name="shield" /> Security & 2FA</a>
                        <a class="dropdown-item" href="{{ route('audit-logs.index') }}"><x-icon name="history" /> Audit logs</a>
                        <div class="dropdown-sep"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item danger"><x-icon name="logout" /> Log out</button>
                        </form>
                    </div>
                </details>
            </div>
        </header>

        <main class="content">
            @yield('content')
        </main>

        <footer class="footer">
            <span>{{ config('app.name') }} · Laravel {{ app()->version() }}</span>
            <span><x-icon name="lock" size="14" /> Session encrypted · pool changes audited</span>
        </footer>
    </div>
</div>

<div class="toasts" aria-live="polite">
    @if (session('status'))
        <div class="toast" role="status">
            <x-icon name="check-circle" />
            <p>{{ session('status') }}</p>
            <button type="button" aria-label="Dismiss">✕</button>
        </div>
    @endif
</div>

<dialog class="modal" id="confirm-dialog">
    <form method="dialog">
        <div class="modal-body">
            <div class="dz-icon"><x-icon name="trash" size="24" /></div>
            <h3 data-confirm-title>Are you sure?</h3>
            <p data-confirm-text>This cannot be undone.</p>
        </div>
        <div class="modal-foot">
            <button value="no" class="btn btn-outline">Cancel</button>
            <button value="yes" class="btn btn-danger">Yes, delete</button>
        </div>
    </form>
</dialog>
</body>
</html>
