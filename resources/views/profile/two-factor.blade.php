@extends('layouts.app')

@section('title', 'Security')

@section('content')
    <div class="page-head rise">
        <div>
            <h1>Security</h1>
            <p>Two-factor authentication adds a 6-digit code from your phone to every sign-in.</p>
        </div>
        @if ($enabled)
            <span class="badge badge-ok"><x-icon name="shield-check" /> 2FA is on</span>
        @else
            <span class="badge badge-warn"><x-icon name="shield" /> 2FA is off</span>
        @endif
    </div>

    <div class="grid grid-side">
        <div class="card rise rise-1">
            @if ($enabled)
                <div class="row" style="gap: 16px; margin-bottom: 20px">
                    <span class="stat-icon tint-green"><x-icon name="shield-check" size="26" /></span>
                    <div>
                        <h2>Your account is protected</h2>
                        <p class="muted small">You'll be asked for a code from your authenticator app each time you sign in. Each code works once.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('two-factor.disable') }}" class="form" style="border-top: 1px solid var(--border); padding-top: 20px"
                      data-confirm="Turn off two-factor?" data-confirm-text="Your account will be protected by your password only.">
                    @csrf
                    @method('DELETE')
                    <div class="field">
                        <label for="password">Confirm your password to turn 2FA off</label>
                        <div class="input-wrap">
                            <x-icon name="lock" />
                            <input id="password" type="password" name="password" required autocomplete="current-password"
                                   @class(['input', 'is-invalid' => $errors->has('password')])>
                        </div>
                        @error('password') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
                    </div>
                    <div><button type="submit" class="btn btn-danger-soft">Turn off 2FA</button></div>
                </form>
            @elseif ($pendingSecret)
                <div class="card-title" style="margin-bottom: 18px"><x-icon name="sparkles" /><h2>Set up your authenticator</h2></div>
                <div class="grid grid-2" style="align-items: start">
                    <div style="text-align: center">
                        <div class="qr">{!! $qrCode !!}</div>
                        <p class="muted tiny" style="margin: 12px 0 6px">Can't scan? Enter this key manually:</p>
                        <div class="secret">
                            <code>{{ $pendingSecret }}</code>
                            <button type="button" class="act" data-copy="{{ $pendingSecret }}" aria-label="Copy key"><x-icon name="copy" size="15" /></button>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="form">
                        @csrf
                        <ol class="steps">
                            <li>Open Google Authenticator, 1Password, Authy or similar.</li>
                            <li>Scan the QR code, or type the key.</li>
                            <li>Enter the 6-digit code it shows.</li>
                        </ol>
                        <div class="field">
                            <label for="code">Code from the app</label>
                            <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code"
                                   placeholder="000000" @class(['input', 'otp', 'is-invalid' => $errors->has('code')])>
                            @error('code') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><x-icon name="shield-check" /> Confirm & turn on</button>
                    </form>
                </div>
            @else
                <div class="promo" style="box-shadow: none">
                    <div class="shield"><x-icon name="shield-check" size="30" /></div>
                    <h3>Add a second lock to your account</h3>
                    <p>Even if someone learns your password, they can't sign in or move your miners to another pool without your phone.</p>
                    <form method="POST" action="{{ route('two-factor.enable') }}">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-lg">Set up 2FA <x-icon name="arrow-right" /></button>
                    </form>
                </div>
            @endif
        </div>

        <aside class="card rise rise-2" style="align-self: start">
            <div class="card-title" style="margin-bottom: 16px"><x-icon name="shield" /><h2>Protection in place</h2></div>
            <ul class="checklist">
                <li><x-icon :name="$enabled ? 'check-circle' : 'x-circle'" :class="$enabled ? 'ok' : 'no'" /> Two-factor authentication</li>
                <li><x-icon name="check-circle" class="ok" /> Passwords hashed with bcrypt</li>
                <li><x-icon name="check-circle" class="ok" /> Login & pool changes rate-limited</li>
                <li><x-icon name="check-circle" class="ok" /> Uploads re-encoded, stored privately</li>
                <li><x-icon name="check-circle" class="ok" /> Encrypted session & 2FA secret</li>
                <li><x-icon name="check-circle" class="ok" /> Every pool change audited</li>
            </ul>
            <a href="{{ route('audit-logs.index') }}" class="btn btn-outline btn-block" style="margin-top: 18px">Review audit log</a>
        </aside>
    </div>
@endsection
