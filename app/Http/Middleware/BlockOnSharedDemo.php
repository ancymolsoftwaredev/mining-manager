<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On a public demo everyone shares one login. Changing its password or
 * turning on 2FA would lock every other visitor out, so those routes are
 * blocked for that one account. Normal accounts are unaffected.
 */
class BlockOnSharedDemo
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isSharedDemoAccount()) {
            return back()->with('status', 'Disabled on the shared demo account. Register your own account to try this.');
        }

        return $next($request);
    }
}
