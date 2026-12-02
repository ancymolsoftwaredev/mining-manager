<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorAuthenticator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request, TwoFactorAuthenticator $twoFactor): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'digits:6']]);

        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Your login attempt expired. Please sign in again.']);
        }

        if (! $twoFactor->verifyForUser($user, $request->input('code'))) {
            throw ValidationException::withMessages(['code' => 'That code is not valid.']);
        }

        $remember = (bool) $request->session()->pull('login.remember', false);
        $request->session()->forget(['login.id', 'login.expires_at']);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('login.id');
        $expiresAt = (int) $request->session()->get('login.expires_at', 0);

        if (! $id || $expiresAt < now()->getTimestamp()) {
            $request->session()->forget(['login.id', 'login.remember', 'login.expires_at']);

            return null;
        }

        return User::find($id);
    }
}
