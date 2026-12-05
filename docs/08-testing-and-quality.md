# 8. Testing and quality

## 8.1 Strategy

| Level | Share | Why |
|---|---|---|
| Feature tests (HTTP) | 143 | Go through routes, middleware, Form Requests, policies and views exactly as a browser would. Most bugs in a CRUD app live in that wiring |
| Unit tests | 1 (Laravel's example) | The domain logic is small and already exercised by feature tests |
| Manual / browser checks | Every page at 1440, 1024, 768 and 390 px, light and dark | Layout, overflow, target sizes, readability |

Tests run on **SQLite in memory** (`phpunit.xml`), so the whole suite takes about 3 seconds. Each test
uses `RefreshDatabase` and factories with states: `User::factory()->role(Role::Support)`, `->pending()`,
`Ticket::factory()->status(...)`, `Interaction::factory()->followUp(...)`.

**Strict mode in tests.** `Model::shouldBeStrict()` is on while running tests
(`AppServiceProvider`): lazy loading (the N+1 problem), filling a non-fillable attribute, or reading a
column that wasn't selected throws, so the test fails. The running app isn't affected.

**External services are faked.** AI tests use `Http::fake()` for Ollama (good answers, invalid JSON,
unknown priority, timeouts). Mail uses the `array` driver and `Notification::fake()`.

## 8.2 Suites

| File | Tests | Covers |
|---|---|---|
| `Auth/*` (6 files) | 18 | Breeze: sign-in, sign-up, verification, password reset, confirmation, update |
| `AuthorizationTest` | 17 | Every 403 case per role: deleting, editing others' notes (IDOR), ticket management, admin area |
| `AiTest` | 13 | Both AI endpoints: success, caching by fingerprint, validation, injection warning, 503 paths, rate limit, data minimisation |
| `TicketTest` | 11 | CRUD, filters, status tabs, priority sort, `resolved_at`, Staff tickets forced Open, quick update |
| `InteractionTest` | 10 | Logging, editing, follow-ups due/overdue/done, reopen on date change, list filters, N+1 query count |
| `CustomerTest` | 9 | CRUD, validation, search, sort, pagination |
| `ReportTest` | 9 | Gates, filters, CSV content and BOM, formula escaping, PDF response and row limit |
| `SensitiveDataTest` | 9 | ID masking, admin-only search and change, the 30-per-hour guessing limit, `#[Hidden]` |
| `LayoutTest` | 8 | Sidebar links per role, one `h1` and a title on every page, heading order, no inline JS handlers, confirm dialog |
| `ErrorPagesTest` | 7 | 403/404/419/429/500/503 render without session or database |
| `DashboardTest` | 6 | Totals, role-scoped lists, charts JSON shape |
| `BackLinkTest` | 6 | "Back to …" from the Referer, per tab, fallback to the parent page |
| `MailpitGateTest` | 5 | Gate sign-in, rate limit, 404 when disabled, redirect to `/mailpit/` |
| `ProfileTest` | 5 | Profile update and account deletion |
| `SearchTest` | 5 | Customers and tickets together, ticket numbers, ID-number rule |
| `RoleTest` | 4 | Pending accounts, approval flow, roles |
| `SecurityHeadersTest` | 1 | Headers on every response |
| `Unit/ExampleTest` | 1 | |
| **Total** | **144** | |

## 8.3 Running

```bash
docker compose exec app php artisan test                         # everything
docker compose exec app php artisan test --filter=TicketTest     # one file
docker compose exec app php artisan test --filter=test_pending_user_cannot_read_customer_data_by_url
```

## 8.4 Continuous integration

`.github/workflows/tests.yml` runs on every push and pull request, with read-only permissions:

1. PHP 8.4 (`gd`, `zip`, `pdo_sqlite`, `mbstring`) and Node 22
2. `composer install`, `npm ci && npm run build` (views need the Vite manifest)
3. `vendor/bin/pint --test` (code style must already be clean)
4. `php artisan test`

The README badge shows the latest result.

## 8.5 Code quality rules

- **Style:** Laravel Pint (PSR-12 based Laravel preset). Run `vendor/bin/pint` before committing.
- **Controllers stay thin**; validation and authorization in Form Requests; query rules in scopes.
- **Every permission is checked on the server**; Blade `@can` only hides buttons.
- **No `{!! !!}`** in views; JavaScript inserts text with `textContent`.
- **Eager-load what lists show** (`with()`); strict mode catches mistakes.
- **Date filters as ranges** on the column, not `whereDate()`.
- **Options live in enums**, never repeated in views.
- **Colours from tokens** (`bg-surface`, `text-ink`), never raw hex, so dark mode keeps working.
- **New packages** need the owner's approval.

The same rules, for new contributors and AI coding agents, are in `AGENTS.md`.

## 8.6 Definition of done

A change is done when: tests cover the new behaviour (including the 403 case for any new action),
`php artisan test` and `pint --test` pass, `npm run build` works, the page has a title and one `h1`,
and the README or these documents are updated if behaviour or setup changed.
