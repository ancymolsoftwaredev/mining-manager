@extends('layouts.guest')

@section('title', 'Log in')

@section('content')
    <h1>Welcome back</h1>
    <p>Sign in to manage your miners and pools.</p>

    <form method="POST" action="{{ route('login') }}" class="form">
        @csrf

        <div class="field">
            <label for="email">Email address</label>
            <div class="input-wrap">
                <x-icon name="user" />
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       @class(['input', 'is-invalid' => $errors->has('email')]) placeholder="you@company.com">
            </div>
            @error('email') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="password">Password</label>
            <div class="input-wrap">
                <x-icon name="lock" />
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       @class(['input', 'is-invalid' => $errors->has('password')]) placeholder="••••••••">
                <button type="button" class="act reveal" data-reveal="password" aria-label="Show password">
                    <x-icon name="eye" class="eye" /><x-icon name="eye-off" class="eye-off" style="display:none" />
                </button>
            </div>
            @error('password') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
        </div>

        <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>

        <button type="submit" class="btn btn-primary btn-lg btn-block">Sign in <x-icon name="arrow-right" /></button>
    </form>

    <p class="auth-alt">New here? <a href="{{ route('register') }}"><strong>Create an account</strong></a></p>
@endsection
