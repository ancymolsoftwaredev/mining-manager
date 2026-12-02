<?php

use App\Http\Middleware\BlockOnSharedDemo;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class]);
        $middleware->alias(['not-demo' => BlockOnSharedDemo::class]);

        // Behind a load balancer (e.g. Render) the proxy must be trusted, or
        // $request->ip() in the audit log is the proxy's IP and URLs come out
        // as http://. Only safe when the app is reachable solely via that proxy.
        if (env('TRUSTED_PROXIES') === '*') {
            $middleware->trustProxies(at: '*');
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 419 = the form's CSRF token belongs to a session that no longer
        // exists (tab left open too long, or the server restarted). Instead
        // of a bare error page, send people back to the form to try again.
        // The request itself is still rejected; nothing is saved.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            return back()
                ->withInput($request->except(['_token', 'password', 'password_confirmation', 'current_password', 'code']))
                ->with('status', 'Your session expired, so the form was not sent. Please try again.');
        });
    })->create();
