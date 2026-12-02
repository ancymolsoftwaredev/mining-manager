@extends('layouts.guest')

@section('title', 'Create account')

@section('content')
    <h1>Create your account</h1>
    <p>It takes a minute. You can add 2FA right after.</p>

    <form method="POST" action="{{ route('register') }}" class="form">
        @csrf

        <div class="field">
            <label for="name">Full name</label>
            <div class="input-wrap">
                <x-icon name="user" />
                <input id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                       @class(['input', 'is-invalid' => $errors->has('name')]) placeholder="Your name">
            </div>
            @error('name') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="email">Email address</label>
            <div class="input-wrap">
                <x-icon name="globe" />
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                       @class(['input', 'is-invalid' => $errors->has('email')]) placeholder="you@company.com">
            </div>
            @error('email') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
        </div>

        <div class="grid grid-2" style="gap: 14px" data-password-pair>
            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <x-icon name="lock" />
                    <input id="password" type="password" name="password" required autocomplete="new-password"
                           minlength="{{ app()->isProduction() ? 10 : 8 }}"
                           @class(['input', 'is-invalid' => $errors->has('password')])>
                    <button type="button" class="act reveal" data-reveal="password" aria-label="Show password">
                        <x-icon name="eye" class="eye" /><x-icon name="eye-off" class="eye-off" style="display:none" />
                    </button>
                </div>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <div class="input-wrap">
                    <x-icon name="lock" />
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input">
                    <button type="button" class="act reveal" data-reveal="password_confirmation" aria-label="Show password">
                        <x-icon name="eye" class="eye" /><x-icon name="eye-off" class="eye-off" style="display:none" />
                    </button>
                </div>
            </div>
        </div>
        <p class="hint" data-match-status aria-live="polite" style="margin-top: -8px">
            @if (app()->isProduction())
                At least 10 characters with letters and numbers. Passwords found in known data leaks are refused.
            @else
                At least 8 characters.
            @endif
        </p>
        @error('password') <p class="error" style="margin-top: -8px"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror

        <button type="submit" class="btn btn-primary btn-lg btn-block">Create account <x-icon name="arrow-right" /></button>
    </form>

    <p class="auth-alt">Already have an account? <a href="{{ route('login') }}"><strong>Sign in</strong></a></p>
@endsection
