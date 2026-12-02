<?php

use App\Http\Middleware\BlockOnSharedDemo;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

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
        //
    })->create();
