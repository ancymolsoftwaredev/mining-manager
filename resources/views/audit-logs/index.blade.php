@extends('layouts.app')

@section('title', 'Audit logs')

@section('content')
    <div class="page-head rise">
        <div>
            <h1>Audit logs</h1>
            <p>Every change to your miners: who, when, from which IP, and what it was before. Entries can't be edited.</p>
        </div>
        <span class="badge badge-ok"><x-icon name="lock" /> Append-only</span>
    </div>

    <div class="card flush rise rise-1">
        <form class="filters" method="GET" action="{{ route('audit-logs.index') }}">
            <select class="input" name="miner" data-autosubmit aria-label="Miner">
                <option value="">All miners</option>
                @foreach ($miners as $m)
                    <option value="{{ $m->id }}" @selected(($filters['miner'] ?? null) == $m->id)>{{ $m->name }}</option>
                @endforeach
            </select>
            <select class="input" name="field" data-autosubmit aria-label="Field">
                <option value="">All fields</option>
                @foreach ($fields as $f)
                    <option value="{{ $f }}" @selected(($filters['field'] ?? null) === $f)>{{ \App\Models\MinerAuditLog::FIELD_LABELS[$f] }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="btn btn-dark" style="height: 40px">Apply</button></noscript>
            @if (array_filter($filters))
                <a href="{{ route('audit-logs.index') }}" class="btn btn-ghost" style="height: 40px">Clear filters</a>
            @endif
            <span class="spacer"></span>
            <span class="muted small">{{ $logs->total() }} {{ \Illuminate\Support\Str::plural('entry', $logs->total()) }}</span>
        </form>

        @if ($logs->isEmpty())
            <div class="empty">
                <div class="dz-icon"><x-icon name="history" size="28" /></div>
                <h3>Nothing logged yet</h3>
                <p>When you add a miner or change a pool, it will appear here.</p>
            </div>
        @else
            @include('audit-logs._table')

            <div class="pager">
                <span>Page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}</span>
                <div class="row">
                    @if ($logs->onFirstPage())
                        <span class="btn btn-outline btn-sm" style="opacity:.45">Newer</span>
                    @else
                        <a class="btn btn-outline btn-sm" href="{{ $logs->previousPageUrl() }}">Newer</a>
                    @endif
                    @if ($logs->hasMorePages())
                        <a class="btn btn-outline btn-sm" href="{{ $logs->nextPageUrl() }}">Older</a>
                    @else
                        <span class="btn btn-outline btn-sm" style="opacity:.45">Older</span>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endsection
