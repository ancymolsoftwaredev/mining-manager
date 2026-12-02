@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $user = auth()->user();
    $passed = collect($checks)->where('ok', true)->count();
    $score = (int) round($passed / count($checks) * 100);
    $sparkMax = max(1, max(array_column($series, 'count')));
    $spark = collect($series)->values()->map(fn ($d, $i) => round($i * (110 / max(1, count($series) - 1)), 1).','.round(36 - $d['count'] / $sparkMax * 30, 1))->implode(' ');
@endphp

@section('content')
    {{-- Hero --------------------------------------------------------- --}}
    <section class="hero rise">
        <div class="hero-body">
            <span class="avatar-wrap">
                @if ($user->avatar_path)
                    <img class="avatar xl" src="{{ route('profile.avatar') }}?v={{ md5($user->avatar_path) }}" alt="">
                @else
                    <span class="avatar xl">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                @endif
            </span>
            <div>
                <h1>Welcome back, <em>{{ \Illuminate\Support\Str::before($user->name, ' ') }}</em></h1>
                <p>Here's what's happening with your mining machines.</p>
                <div class="hero-meta">
                    <span class="hero-chip"><span class="live"></span> Signed in securely</span>
                    <span class="hero-chip"><x-icon name="calendar" size="14" /> {{ now()->format('l, M j, Y') }}</span>
                    <span class="hero-chip"><x-icon name="clock" size="14" />
                        Last pool change: {{ $lastChange ? \Illuminate\Support\Carbon::parse($lastChange)->diffForHumans() : 'none yet' }}
                    </span>
                </div>
            </div>
        </div>
        <x-rig-art />
    </section>

    {{-- Stats --------------------------------------------------------- --}}
    <section class="grid grid-4" style="margin-bottom: 24px">
        <a href="{{ route('miners.index') }}" class="stat tint-gold rise rise-1">
            <span class="stat-icon"><x-icon name="cpu" size="24" /></span>
            <div>
                <div class="stat-label">Total miners</div>
                <div class="stat-value">{{ $miners->count() }}</div>
                <span @class(['stat-meta', 'flat' => $addedThisMonth === 0])><x-icon name="arrow-up" size="13" /> {{ $addedThisMonth }} added this month</span>
            </div>
        </a>

        <a href="{{ route('audit-logs.index') }}" class="stat tint-green rise rise-2">
            <span class="stat-icon"><x-icon name="activity" size="24" /></span>
            <div>
                <div class="stat-label">Changes · last {{ $range }} days</div>
                <div class="stat-value">{{ $changeCount }}</div>
                <span @class(['stat-meta', 'down' => $changeDelta < 0, 'flat' => $changeDelta === 0])>
                    {{ $changeDelta > 0 ? '+' : '' }}{{ $changeDelta }} vs previous {{ $range }} days
                </span>
            </div>
            <svg class="spark" viewBox="0 0 110 40" preserveAspectRatio="none" aria-hidden="true">
                <polyline points="{{ $spark }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--tint)"/>
            </svg>
        </a>

        <a href="{{ route('miners.index', ['protocol' => 'ssl']) }}" class="stat tint-plum rise rise-3">
            <span class="stat-icon"><x-icon name="lock" size="24" /></span>
            <div>
                <div class="stat-label">Encrypted pools (SSL)</div>
                <div class="stat-value">{{ $sslShare }}<small>%</small></div>
                <span class="stat-meta flat">{{ $tcpCount }} still on plain TCP</span>
            </div>
        </a>

        <a href="{{ route('two-factor.show') }}" class="stat tint-blue rise rise-4">
            <span class="stat-icon"><x-icon name="shield-check" size="24" /></span>
            <div>
                <div class="stat-label">Security score</div>
                <div class="stat-value">{{ $score }}<small>%</small></div>
                @if ($user->hasTwoFactorEnabled())
                    <span class="stat-meta"><x-icon name="check" size="13" /> All checks passing</span>
                @else
                    <span class="stat-meta down">Turn on 2FA to reach 100%</span>
                @endif
            </div>
        </a>
    </section>

    {{-- Chart + pools ------------------------------------------------- --}}
    <section class="grid grid-dash" style="margin-bottom: 24px">
        <div class="card rise rise-2">
            <div class="card-head">
                <div class="card-title"><x-icon name="chart" /><h2>Pool change activity</h2></div>
                <div class="segmented" role="group" aria-label="Range">
                    <a href="{{ route('dashboard', ['range' => 7]) }}" @class(['on' => $range === 7])>7 days</a>
                    <a href="{{ route('dashboard', ['range' => 30]) }}" @class(['on' => $range === 30])>30 days</a>
                </div>
            </div>

            <div class="chart">
                <svg viewBox="0 0 {{ $chart['width'] }} {{ $chart['height'] }}" role="img" aria-label="Number of pool and worker changes per day">
                    <defs>
                        <linearGradient id="area-fill" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#D2A86A" stop-opacity=".45"/>
                            <stop offset="1" stop-color="#D2A86A" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    @foreach ($chart['gridlines'] as $g)
                        <line class="grid-line" x1="0" x2="{{ $chart['width'] }}" y1="{{ $g['y'] }}" y2="{{ $g['y'] }}"/>
                        <text class="axis" x="{{ $chart['width'] }}" y="{{ $g['y'] - 4 }}" text-anchor="end">{{ $g['value'] }}</text>
                    @endforeach
                    <path class="area" d="{{ $chart['area'] }}"/>
                    <path class="line" d="{{ $chart['line'] }}"/>
                    @foreach ($chart['points'] as $i => $p)
                        @if ($p['tick'])
                            <text class="axis" x="{{ $p['x'] }}" y="{{ $chart['height'] - 6 }}" text-anchor="middle">{{ $p['tick'] }}</text>
                        @endif
                        <circle class="pt" data-i="{{ $i }}" cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="{{ $range === 7 ? 4.5 : 3 }}" data-count="{{ $p['count'] }}" data-label="{{ $p['label'] }}"/>
                        <rect class="hit" data-i="{{ $i }}" x="{{ $p['x'] - 10 }}" y="0" width="20" height="{{ $chart['baseline'] }}"><title>{{ $p['label'] }}: {{ $p['count'] }}</title></rect>
                    @endforeach
                </svg>
                <div class="chart-tip"></div>
                @if ($changeCount === 0)
                    <div class="chart-empty">No pool changes in this period.<br>Change a miner's pool and it will show up here.</div>
                @endif
            </div>
        </div>

        <div class="card rise rise-3">
            <div class="card-head">
                <div class="card-title"><x-icon name="pie" /><h2>Pools in use</h2></div>
                <a href="{{ route('miners.index') }}" class="btn btn-ghost btn-sm">All miners <x-icon name="arrow-right" size="14" /></a>
            </div>
            @if ($pools['slices'])
                <div class="donut-wrap">
                    <div class="donut" style="--g: {{ $pools['gradient'] }}">
                        <div class="donut-center"><strong>{{ count($pools['slices']) }}</strong><span>{{ \Illuminate\Support\Str::plural('pool', count($pools['slices'])) }}</span></div>
                    </div>
                    <ul class="legend">
                        @foreach ($pools['slices'] as $slice)
                            <li>
                                <span class="sw" style="background: {{ $slice['colour'] }}"></span>
                                <span class="host" title="{{ $slice['host'] }}">{{ $slice['host'] }}</span>
                                <span class="n">{{ $slice['count'] }}</span>
                                <span class="muted tiny">{{ $slice['percent'] }}%</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <div class="empty" style="padding: 20px 0">
                    <p>Add a miner to see how your hashrate is spread across pools.</p>
                </div>
            @endif
        </div>
    </section>

    {{-- Miners + activity -------------------------------------------- --}}
    <section class="stack" style="margin-bottom: 24px">
        <div class="card flush rise rise-3">
            <div class="card-head">
                <div class="card-title"><x-icon name="cpu" /><h2>My miners</h2></div>
                <div class="row">
                    <a href="{{ route('miners.index') }}" class="btn btn-ghost btn-sm">Manage all</a>
                    <a href="{{ route('miners.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" size="15" /> Add miner</a>
                </div>
            </div>
            <div style="margin-top: 16px">
                @if ($recentMiners->isEmpty())
                    <div class="empty">
                        <div class="dz-icon"><x-icon name="server" size="28" /></div>
                        <h3>No miners yet</h3>
                        <p>Add your first machine with its IP, pool and worker name.</p>
                        <a href="{{ route('miners.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add your first miner</a>
                    </div>
                @else
                    @include('miners._table', ['miners' => $recentMiners])
                @endif
            </div>
        </div>

        <div class="grid grid-dash">
            <div class="card rise rise-4">
                <div class="card-head">
                    <div class="card-title"><x-icon name="history" /><h2>Recent activity</h2></div>
                    <a href="{{ route('audit-logs.index') }}" class="btn btn-ghost btn-sm">View all <x-icon name="arrow-right" size="14" /></a>
                </div>
                @if ($activity->isEmpty())
                    <p class="muted small">No activity yet.</p>
                @else
                    <ul class="timeline">
                        @foreach ($activity as $log)
                            @php
                                $created = $log->old_value === null;
                                [$tint, $icon] = match (true) {
                                    $created => ['tint-blue', 'plus'],
                                    $log->field === 'pool_url' => ['tint-gold', 'globe'],
                                    $log->field === 'worker_name' => ['tint-plum', 'user'],
                                    default => ['tint-green', 'edit'],
                                };
                            @endphp
                            <li>
                                <span class="tl-icon {{ $tint }}"><x-icon :name="$icon" size="16" /></span>
                                <div class="tl-body">
                                    <strong>{{ $created ? 'Miner added' : $log->label().' updated' }}</strong>
                                    <span>{{ $log->miner?->name ?? 'Deleted miner' }} · <code>{{ $log->new_value }}</code></span>
                                </div>
                                <span class="tl-time">{{ $log->created_at->diffForHumans(short: true) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if ($user->hasTwoFactorEnabled())
                <div class="card rise rise-5">
                    <div class="score">
                        <div class="score-ring" style="--p: {{ $score }}"><span>{{ $score }}%</span></div>
                        <div><h2>Security center</h2><p class="muted small">Your account is well protected.</p></div>
                    </div>
                    <ul class="checklist">
                        @foreach ($checks as $c)
                            <li><x-icon :name="$c['ok'] ? 'check-circle' : 'x-circle'" :class="$c['ok'] ? 'ok' : 'no'" /> {{ $c['label'] }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ route('two-factor.show') }}" class="btn btn-outline btn-block" style="margin-top: 18px">Manage security <x-icon name="arrow-right" size="15" /></a>
                </div>
            @else
                <div class="promo rise rise-5">
                    <div class="shield"><x-icon name="shield-check" size="30" /></div>
                    <h3>Enable two-factor</h3>
                    <p>A stolen password shouldn't be enough to point your miners at someone else's pool.</p>
                    <a href="{{ route('two-factor.show') }}" class="btn btn-primary">Enable now <x-icon name="arrow-right" size="15" /></a>
                </div>
            @endif
        </div>
    </section>
@endsection
