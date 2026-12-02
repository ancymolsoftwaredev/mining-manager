<?php

namespace App\Http\Controllers;

use App\Services\TwoFactorAuthenticator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Enabling / disabling 2FA from the security page.
 *
 * Setup is two steps on purpose: the secret only gets saved on the user
 * after they prove their authenticator app produces correct codes,
 * otherwise a mistyped scan would lock them out.
 */
class TwoFactorController extends Controller
{
    public function show(Request $request, TwoFactorAuthenticator $twoFactor): View
    {
        $user = $request->user();
        $pendingSecret = $request->session()->get('two_factor.pending_secret');

        return view('profile.two-factor', [
            'enabled' => $user->hasTwoFactorEnabled(),
            'pendingSecret' => $pendingSecret,
            'qrCode' => $pendingSecret ? $twoFactor->qrCodeSvg($user, $pendingSecret) : null,
        ]);
    }

    public function store(Request $request, TwoFactorAuthenticator $twoFactor): RedirectResponse
    {
        if (! $request->user()->hasTwoFactorEnabled()) {
            $request->session()->put('two_factor.pending_secret', $twoFactor->generateSecret());
        }

        return redirect()->route('two-factor.show');
    }

    public function confirm(Request $request, TwoFactorAuthenticator $twoFactor): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'digits:6']]);

        $secret = $request->session()->get('two_factor.pending_secret');

        if (! $secret) {
            return redirect()->route('two-factor.show');
        }

        $timestep = $twoFactor->verify($secret, $request->input('code'));

        if ($timestep === null) {
            throw ValidationException::withMessages(['code' => 'That code is not valid. Check the time on your phone and try again.']);
        }

        $request->user()->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_timestep' => $timestep,
        ])->save();

        $request->session()->forget('two_factor.pending_secret');

        return redirect()->route('two-factor.show')->with('status', 'Two-factor authentication is on.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $request->user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_timestep' => null,
        ])->save();

        return redirect()->route('two-factor.show')->with('status', 'Two-factor authentication is off.');
    }
}
