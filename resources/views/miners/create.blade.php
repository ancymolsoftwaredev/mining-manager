@extends('layouts.app')

@section('title', 'Add miner')

@section('content')
    <a href="{{ route('miners.index') }}" class="breadcrumb"><x-icon name="arrow-left" size="14" /> My miners</a>
    <div class="page-head rise">
        <div>
            <h1>Add a miner</h1>
            <p>Register a machine and the pool it should mine on.</p>
        </div>
    </div>

    <div class="grid grid-side">
        <form method="POST" action="{{ route('miners.store') }}" class="card form rise rise-1">
            @csrf

            <div class="grid grid-2" style="gap: 16px">
                <div class="field">
                    <label for="name">Miner name</label>
                    <div class="input-wrap">
                        <x-icon name="cpu" />
                        <input id="name" name="name" value="{{ old('name') }}" placeholder="Antminer S19 · rack A3" required
                               @class(['input', 'is-invalid' => $errors->has('name')])>
                    </div>
                    @error('name') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="ip_address">IP address</label>
                    <div class="input-wrap">
                        <x-icon name="wifi" />
                        <input id="ip_address" name="ip_address" value="{{ old('ip_address') }}" placeholder="192.168.1.50" required
                               @class(['input', 'mono', 'is-invalid' => $errors->has('ip_address')])>
                    </div>
                    @error('ip_address') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
                </div>
            </div>

            <div class="field">
                <label for="pool_url">Pool URL</label>
                <div class="input-wrap">
                    <x-icon name="globe" />
                    <input id="pool_url" name="pool_url" value="{{ old('pool_url') }}" placeholder="stratum+ssl://eu.pool.example.com:443" required
                           @class(['input', 'mono', 'is-invalid' => $errors->has('pool_url')])>
                </div>
                @error('pool_url')
                    <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p>
                @else
                    <p class="hint">Must be <code>stratum+tcp://host:port</code> or <code>stratum+ssl://host:port</code>.</p>
                @enderror
            </div>

            <div class="field">
                <label for="worker_name">Worker name</label>
                <div class="input-wrap">
                    <x-icon name="user" />
                    <input id="worker_name" name="worker_name" value="{{ old('worker_name') }}" placeholder="account.rig01" required
                           @class(['input', 'mono', 'is-invalid' => $errors->has('worker_name')])>
                </div>
                @error('worker_name')
                    <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p>
                @else
                    <p class="hint">Letters, numbers, dot, dash and underscore.</p>
                @enderror
            </div>

            <div class="row" style="margin-top: 6px">
                <button type="submit" class="btn btn-primary"><x-icon name="check" /> Save miner</button>
                <a href="{{ route('miners.index') }}" class="btn btn-ghost">Cancel</a>
            </div>
        </form>

        <aside class="card rise rise-2">
            <div class="card-title" style="margin-bottom: 14px"><x-icon name="info" /><h2>Good to know</h2></div>
            <ul class="steps">
                <li>Prefer <strong>stratum+ssl://</strong>. Plain TCP lets anyone on the path change your shares.</li>
                <li>The first pool is recorded in the audit log, so the history starts on day one.</li>
                <li>Pool changes are rate-limited to protect you if your session is ever stolen.</li>
            </ul>
        </aside>
    </div>
@endsection
