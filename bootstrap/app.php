<?php

use App\Http\Middleware\EnsureUserIsApproved;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Short name for routes: ->middleware('approved')
        $middleware->alias([
            'approved' => EnsureUserIsApproved::class,
        ]);

        // Requests that reach the app through the mailpit-gate proxy (Docker network) carry the
        // visitor's real address and https in X-Forwarded-* headers. Trust them only from there,
        // and only those two headers (the host and port come from the Host header as usual).
        $middleware->trustProxies(
            at: ['172.16.0.0/12'],
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Every response (pages, JSON, downloads, error pages) gets the browser security headers.
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
