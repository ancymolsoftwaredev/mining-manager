@extends('layouts.guest')

@section('title', 'Two-factor check')

@section('content')
    <div class="dz-icon" style="margin-bottom: 18px"><x-icon name="shield-check" size="26" /></div>
    <h1>One more step</h1>
    <p>Open your authenticator app and enter the 6-digit code for {{ config('app.name') }}.</p>

    <form method="POST" action="{{ route('two-factor.challenge') }}" class="form">
        @csrf

        <div class="field">
            <label for="code">Authentication code</label>
            <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus
                   autocomplete="one-time-code" data-otp-submit placeholder="000000"
                   @class(['input', 'otp', 'is-invalid' => $errors->has('code')])>
            @error('code') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
            <p class="hint">Codes change every 30 seconds. Each code works only once.</p>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block">Verify & sign in</button>
    </form>

    <p class="auth-alt"><a href="{{ route('login') }}">← Back to sign in</a></p>
@endsection
