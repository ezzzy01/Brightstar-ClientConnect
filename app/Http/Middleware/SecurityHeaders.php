<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds browser security headers to every response. It runs AFTER the controller (it changes
 * the response on its way out) and is registered globally in bootstrap/app.php, so pages,
 * JSON, downloads and error pages all get them.
 *
 * Not yet: Content-Security-Policy (needs Alpine's CSP build and nonces, and the Vite dev
 * server complicates it) and HSTS (needs HTTPS first). Both are production steps. One step is
 * done: the views have no inline onclick / onsubmit handlers (LayoutTest checks), so a CSP
 * would only need a nonce for the small theme script in <head>.
 */
class SecurityHeaders
{
    private const HEADERS = [
        // No other site may show ClientConnect inside a frame to trick a click (clickjacking).
        'X-Frame-Options' => 'DENY',
        // The browser must trust the Content-Type we send and never guess, so a file can't run as a script.
        'X-Content-Type-Options' => 'nosniff',
        // Other sites see only our domain, never full URLs such as /customers?q=<a name>.
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        // The app never needs the camera, microphone or location: refuse them outright.
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }
}
