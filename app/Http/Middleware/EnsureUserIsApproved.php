<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs before every CRM page. A logged-in user whose account an admin hasn't
 * approved yet is sent to the "waiting for approval" page instead.
 */
class EnsureUserIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->isApproved()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Your account is waiting for approval.'], 403)
                : redirect()->route('pending');
        }

        return $next($request);
    }
}
