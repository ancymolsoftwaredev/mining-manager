@extends('layouts.app')

@section('title', $miner->name)

@php
    $ssl = str_starts_with($miner->pool_url, 'stratum+ssl://');
    $detailsTab = $errors->hasAny(['name', 'ip_address']);
@endphp

@section('content')
    <a href="{{ route('miners.index') }}" class="breadcrumb"><x-icon name="arrow-left" size="14" /> My miners</a>

    <div class="page-head rise">
        <div class="row" style="gap: 16px">
            <span class="stat-icon tint-gold"><x-icon name="cpu" size="26" /></span>
            <div>
                <h1>{{ $miner->name }}</h1>
                <p class="row" style="gap: 8px; margin-top: 6px">
                    @if ($ssl)
                        <span class="badge badge-ssl"><x-icon name="lock" /> SSL pool</span>
                    @else
                        <span class="badge badge-tcp"><x-icon name="unlock" /> TCP pool</span>
                    @endif
                    <span class="muted small">Updated {{ $miner->updated_at->diffForHumans() }}</span>
                </p>
            </div>
        </div>
        <form method="POST" action="{{ route('miners.destroy', $miner) }}"
              data-confirm="Delete {{ $miner->name }}?" data-confirm-text="The miner is removed. Its audit history is kept.">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger-soft"><x-icon name="trash" size="16" /> Delete miner</button>
        </form>
    </div>

    <div class="grid grid-2" style="margin-bottom: 24px">
        <div class="card rise rise-1">
            <div class="card-head"><div class="card-title"><x-icon name="server" /><h2>Overview</h2></div></div>
            <dl class="details">
                <dt>IP address</dt>
                <dd class="row"><code>{{ $miner->ip_address }}</code>
                    <button type="button" class="act" data-copy="{{ $miner->ip_address }}" aria-label="Copy IP"><x-icon name="copy" size="15" /></button></dd>
                <dt>Current pool</dt>
                <dd class="row"><code>{{ $miner->pool_url }}</code>
                    <button type="button" class="act" data-copy="{{ $miner->pool_url }}" aria-label="Copy pool URL"><x-icon name="copy" size="15" /></button></dd>
                <dt>Pool host</dt>
                <dd>{{ parse_url($miner->pool_url, PHP_URL_HOST) }} <span class="muted">: {{ parse_url($miner->pool_url, PHP_URL_PORT) }}</span></dd>
                <dt>Worker</dt>
                <dd><code>{{ $miner->worker_name }}</code></dd>
                <dt>Added</dt>
                <dd>{{ $miner->created_at->format('M j, Y · H:i') }}</dd>
                <dt>Changes logged</dt>
                <dd>{{ $auditLogs->count() }}</dd>
            </dl>
        </div>

        <div class="card rise rise-2" id="pool">
            <div class="tabs" data-tabs>
                <button type="button" data-tab="tab-pool" @class(['on' => ! $detailsTab])>Change pool</button>
                <button type="button" data-tab="tab-details" @class(['on' => $detailsTab])>Edit details</button>
            </div>

            <form method="POST" action="{{ route('miners.pool.update', $miner) }}" class="form tab-panel" id="tab-pool" @if ($detailsTab) hidden @endif>
                @csrf
                @method('PATCH')

                <div class="field">
                    <label for="pool_url">Pool URL</label>
                    <div class="input-wrap">
                        <x-icon name="globe" />
                        <input id="pool_url" name="pool_url" value="{{ old('pool_url', $miner->pool_url) }}" required
                               @class(['input', 'mono', 'is-invalid' => $errors->has('pool_url')])>
                    </div>
                    @error('pool_url')
                        <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p>
                    @else
                        <p class="hint">stratum+tcp:// or stratum+ssl:// with host and port.</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="worker_name">Worker name</label>
                    <div class="input-wrap">
                        <x-icon name="user" />
                        <input id="worker_name" name="worker_name" value="{{ old('worker_name', $miner->worker_name) }}" required
                               @class(['input', 'mono', 'is-invalid' => $errors->has('worker_name')])>
                    </div>
                    @error('worker_name') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-primary"><x-icon name="check" /> Save pool</button>
            </form>

            <form method="POST" action="{{ route('miners.update', $miner) }}" class="form tab-panel" id="tab-details" @unless ($detailsTab) hidden @endunless>
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="name">Miner name</label>
                    <div class="input-wrap">
                        <x-icon name="cpu" />
                        <input id="name" name="name" value="{{ old('name', $miner->name) }}" required
                               @class(['input', 'is-invalid' => $errors->has('name')])>
                    </div>
                    @error('name') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="ip_address">IP address</label>
                    <div class="input-wrap">
                        <x-icon name="wifi" />
                        <input id="ip_address" name="ip_address" value="{{ old('ip_address', $miner->ip_address) }}" required
                               @class(['input', 'mono', 'is-invalid' => $errors->has('ip_address')])>
                    </div>
                    @error('ip_address') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-primary"><x-icon name="check" /> Save details</button>
            </form>
        </div>
    </div>

    <div class="card flush rise rise-3">
        <div class="card-head">
            <div class="card-title"><x-icon name="history" /><h2>Change history</h2></div>
            <a href="{{ route('audit-logs.index', ['miner' => $miner->id]) }}" class="btn btn-ghost btn-sm">Open in audit log <x-icon name="arrow-right" size="14" /></a>
        </div>
        <div style="margin-top: 16px">
            @if ($auditLogs->isEmpty())
                <p class="muted small" style="padding: 0 22px 22px">No changes recorded.</p>
            @else
                @include('audit-logs._table', ['logs' => $auditLogs, 'showMiner' => false])
            @endif
        </div>
    </div>
@endsection
