<?php

namespace App\Http\Controllers\DevTools;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Sign-in page for the Mailpit test inbox (development only).
 *
 * The mailpit-gate container (Caddy) sits in front of Mailpit on :8025. For every request it
 * calls check(); 204 lets the request through, anything else is sent back to the browser,
 * so a guest gets redirected to login(). The login is separate from the CRM accounts:
 * MAILPIT_USER / MAILPIT_PASSWORD from .env. If no password is set, these pages don't exist.
 */
class MailpitGateController extends Controller
{
    private const SESSION_KEY = 'mailpit_gate_user';

    /** Mailpit runs under /mailpit/ (MP_WEBROOT), so the CRM and the inbox can share one address. */
    public const INBOX = '/mailpit/';

    public function check(Request $request): Response
    {
        $this->ensureEnabled();

        return $request->session()->get(self::SESSION_KEY) === config('services.mailpit.user')
            ? response()->noContent()
            : response('', 302, ['Location' => '/_gate/login']); // relative: stays on the Mailpit address
    }

    public function showLogin(Request $request)
    {
        $this->ensureEnabled();

        return view('dev.mailpit-login');
    }

    public function login(Request $request)
    {
        $this->ensureEnabled();
        $data = $request->validate(['username' => ['required', 'string'], 'password' => ['required', 'string']]);

        // 5 tries a minute per IP, like the CRM login.
        $key = 'mailpit-gate:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'username' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        // hash_equals: compares in constant time, so the answer time doesn't leak the password.
        $ok = hash_equals((string) config('services.mailpit.user'), $data['username'])
            && hash_equals((string) config('services.mailpit.password'), $data['password']);

        if (! $ok) {
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['username' => 'Wrong username or password.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate(); // new session id after login (stops session fixation)
        $request->session()->put(self::SESSION_KEY, $data['username']);

        return redirect(self::INBOX);
    }

    public function logout(Request $request)
    {
        $this->ensureEnabled();
        $request->session()->forget(self::SESSION_KEY);

        return redirect('/_gate/login');
    }

    private function ensureEnabled(): void
    {
        abort_unless(filled(config('services.mailpit.password')), 404);
    }
}
