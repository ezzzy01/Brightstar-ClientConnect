# 9. Security

## 9.1 Assets and threats

| Asset | Why it matters |
|---|---|
| Customer personal data: names, phones, addresses, **ID numbers** | PDPA (Malaysia); an ID number contains a date of birth |
| Staff accounts and roles | An admin account can export every customer |
| Interaction notes and tickets | Commercial information |

## 9.2 Controls by threat (OWASP Top 10, 2021)

| Threat | Control | Where |
|---|---|---|
| A01 Broken access control | Policies per record, gates, `approved` middleware; IDOR on interactions blocked; staff tickets forced Open; admin can't change own account | `app/Policies`, `AppServiceProvider`, `TicketRequest::ticketData()`; `AuthorizationTest` |
| A01 Mass assignment | `#[Fillable]` allow-lists; `role`, `approved_at`, `created_by`, `user_id`, `customer_id` never fillable | Models, [Authorization 5.6](05-authorization.md) |
| A02 Sensitive data exposure | ID masking, `#[Hidden]`, admin-only customer export, no IDs in AI prompts or logs | `Customer`, `<x-id-number>`, `CustomerInsights` |
| A03 Injection (SQL) | Eloquent / query builder bindings everywhere; `orderByRaw` uses a fixed `CASE` from the enum, never input | Models, controllers |
| A03 Injection (XSS) | Blade `{{ }}` escaping, no `{!! !!}`; `textContent` in JavaScript; confirm questions are escaped attributes | Views, `resources/js` |
| A03 Injection (CSV formulas) | Cells starting with `=`, `+`, `-`, `@`, tab or CR are prefixed with `'` | `ReportExport::safeCell()`; `ReportTest` |
| A03 Prompt injection | History wrapped in tags and treated as data; JSON schema output validated against enums; visible warning on suspicious text; AI never writes to the database | `app/Services` |
| A04 Insecure design (guessing ID numbers) | Admin-only full-number search; 30 ID checks per hour per non-admin, atomic counter, logged | `Customer::scopeSearch`, `CustomerRequest` |
| A05 Misconfiguration | Security headers on every response; debug off in public mode; host ports bound to 127.0.0.1; Mailpit behind a sign-in | `SecurityHeaders`, `compose.public.yaml` |
| A07 Authentication | Breeze: bcrypt, login throttling, session regeneration, email verification, password reset tokens; admin approval | `routes/auth.php` |
| A07 Session | CSRF on every non-GET request; database sessions; session id regenerated at sign-in | `web` middleware group |
| A08 Integrity | Locked dependency versions (`composer.lock`, `package-lock.json`); CI on every push | `.github/workflows/tests.yml` |
| A10 SSRF | dompdf remote loading off (logo embedded as base64); Ollama bridge allows only `POST /api/chat` with a key | `reports/pdf.blade.php`, `docker/ollama-bridge` |
| Clickjacking | `X-Frame-Options: DENY` | `SecurityHeaders` |
| Denial of wallet / resources | AI limited to 10 requests per minute per user; PDF limited to 500 rows | `AppServiceProvider`, `ReportController` |
| Host header poisoning (public mode) | Caddy sends a fixed `Host` (`PUBLIC_HOST`) upstream | `docker/mailpit-gate/Caddyfile` |
| Debug pages in public mode | `APP_DEBUG=false` set in `compose.public.yaml`; `artisan serve --no-reload` so the setting reaches the running server | `compose.public.yaml`, `docker/app/start.sh` |
| Demo data left changed or abused | Nightly reset at 03:00 (database reseeded, Mailpit emptied) | 7.2 |
| Spoofed client IP (public mode) | Only `X-Forwarded-For` / `-Proto` trusted, only from the Docker network | `bootstrap/app.php` |

## 9.3 Response headers

| Header | Value | Purpose |
|---|---|---|
| `X-Frame-Options` | `DENY` | No framing by other sites |
| `X-Content-Type-Options` | `nosniff` | Browser uses the declared content type |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | Other sites never see full URLs such as `/customers?q=<name>` |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` | Features the app never needs are refused |
| `Content-Security-Policy` | `sandbox` (Mailpit message views and API only) | Email bodies can't run script on the CRM's address |

## 9.4 Known limits

| Limit | Mitigation now | Next step |
|---|---|---|
| No site-wide Content-Security-Policy | No inline handlers in views (tested) | Add a CSP with a nonce for the theme script |
| No HSTS | HTTPS is the proxy's job in public mode | Add HSTS in production |
| Prompt injection still succeeds sometimes in testing | AI only suggests, shows a warning, never saves | Keep a person in the loop; evaluate stronger models |
| Demo accounts with a known password | Documented; share the public address only with trusted people | Remove seeded accounts in production |
| `php artisan serve` as the web server | Fine for a demo | PHP-FPM behind Nginx/Caddy |

## 9.5 Dependency checks

`composer audit` and `npm audit` reported no known vulnerabilities on 4 Dec 2026. Re-run them before
each release.

## 9.6 Reporting a problem

Open a private security advisory on the GitHub repository rather than a public issue.
