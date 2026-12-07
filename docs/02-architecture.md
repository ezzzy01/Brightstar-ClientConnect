# 2. Architecture

## 2.1 System context

![How ClientConnect fits together](images/architecture.png)

ClientConnect is a server-rendered monolith. The browser requests a page, Laravel renders it with
Blade and returns complete HTML. JavaScript is progressive enhancement: Alpine.js for small widgets,
Chart.js for the dashboard, `fetch()` for the AI helpers and chart data. Every page works for reading
and form submission before any JavaScript runs, except the charts and AI buttons themselves.

| Container | Image | Role | Port (host) |
|---|---|---|---|
| `app` | `php:8.4-cli-alpine` + `pdo_mysql`, `zip`, `gd` (`Dockerfile`) | Laravel via `php artisan serve`, 4 workers | `127.0.0.1:8000` |
| `mysql` | `mysql:8.4` | Data, sessions, cache; named volume `mysql-data` | `127.0.0.1:3307` |
| `node` | `node:22-alpine` | Vite dev server (hot reload); not used in public mode | `127.0.0.1:5173` |
| `mailpit` | `axllent/mailpit:v1.34.1` | Catches outgoing mail (SMTP `mailpit:1025`), web UI under `/mailpit/` | none |
| `mailpit-gate` | `caddy:2` | Sign-in in front of Mailpit; public entry on 8088 in public mode; compression and caching of built files | `127.0.0.1:8025`, `127.0.0.1:8088` |
| `ollama-bridge` | `caddy:2`, profile `ollama-bridge` | Lets the app reach Ollama on a Linux host; only `POST /api/chat` with a key | `172.17.0.1:11434` |

All host ports bind to `127.0.0.1`, so nothing is reachable from the local network unless a proxy
(for example Tailscale Funnel in [public mode](07-deployment-and-operations.md)) is put in front.

## 2.2 Request lifecycle

![The path of one request](images/request-lifecycle.png)

1. **Routing.** `routes/web.php` maps the URL to a controller method. Resource routes are used for
   customers and tickets; interactions use shallow nested routes (create under a customer, edit by
   their own id).
2. **Global middleware.** The `web` group starts the session, encrypts cookies and checks the CSRF
   token on every non-GET request (419 if missing). `SecurityHeaders` is appended globally and adds
   headers to every response on the way out. In public mode `TrustProxies` accepts `X-Forwarded-For`
   and `X-Forwarded-Proto` from the Docker network only.
3. **Route middleware.** CRM routes require `auth` (signed in), `verified` (email confirmed) and
   `approved` (`EnsureUserIsApproved`). The admin area adds `can:viewAny,App\Models\User`; AI
   endpoints add `throttle:ai`.
4. **Route model binding.** `{customer}`, `{ticket}`, `{interaction}`, `{user}` are resolved to models
   by primary key; a missing row is a 404.
5. **Form Request.** `authorize()` runs first and asks the policy; `false` is a 403 before any
   validation message can reveal data. `rules()` then validates; failure redirects back with errors
   and old input (or returns 422 JSON for `fetch()` requests).
6. **Controller.** Thin: reads validated data, calls Eloquent, returns a view or a redirect with a
   flash message. Controller methods without a Form Request call `Gate::authorize()` directly.
7. **Model layer.** Eloquent models with casts to enums, query scopes, relationships and model events
   (for example `Ticket::saving` keeps `resolved_at` in step with the status).
8. **Response.** Blade renders the view; Vite's manifest supplies hashed CSS and JS URLs.

## 2.3 Back-end structure

| Layer | Location | Responsibility |
|---|---|---|
| Routes | `routes/web.php`, `routes/auth.php` | URL → controller, middleware groups, route constraints (`whereIn('type', ...)`) |
| Middleware | `app/Http/Middleware` | `EnsureUserIsApproved`, `SecurityHeaders`; registered in `bootstrap/app.php` |
| Controllers | `app/Http/Controllers` | One per area; `Admin\UserController`; `DevTools\MailpitGateController` |
| Form Requests | `app/Http/Requests` | `CustomerRequest`, `InteractionRequest`, `TicketRequest` (+ `ticketData()`), `ReportRequest` |
| Policies and gates | `app/Policies`, `app/Providers/AppServiceProvider.php` | Per-record rules; gates for exports, sensitive data, reports; the `ai` rate limiter |
| Models | `app/Models` | `User`, `Customer`, `Interaction`, `Ticket`: relationships, scopes, casts, events |
| Enums | `app/Enums` | `Role`, `InteractionType`, `TicketStatus`, `TicketPriority`: values, labels, badge colours, sort SQL |
| Reports | `app/Reports`, `app/Exports` | Abstract `Report` + `CustomerReport`, `TicketReport`; `ReportExport` for Laravel Excel |
| Services | `app/Services` | `LocalAi` (Ollama HTTP client), `CustomerInsights`, `TicketTriage` |
| View components | `app/View/Components`, `resources/views/components` | `Sidebar`, `BackLink`, `<x-page-header>`, `<x-id-number>`, `<x-confirm-dialog>`, `<x-icon>` |
| Notifications | `app/Notifications/AccountApproved.php` | Email sent when an admin approves an account |

**Patterns used**

- **Resource controllers + Form Requests:** validation and authorization never live in the controller body.
- **Query scopes as the single source of filter rules:** `Customer::search()` and `Ticket::filter()` are
  used by the lists, the reports and the global search, so a rule (for example "only admins search by
  ID number") is written once.
- **Template method for reports:** `Report` defines `query()`, `headings()`, `row()`, `summary()`; the
  preview, CSV and PDF all consume the same object.
- **Service classes for external calls:** `LocalAi` wraps HTTP and error handling; callers get an array
  or an `AiUnavailable` exception.
- **Enums carry presentation and ordering:** `TicketPriority::orderBySql()` returns the `CASE` used to sort
  by urgency everywhere.

## 2.4 Front-end structure

| File | Loaded | Purpose |
|---|---|---|
| `resources/css/app.css` | Every page | Tailwind layers, colour tokens as CSS variables (light and dark), `.btn`, `.card`, `.table-stack` (phone cards) |
| `resources/js/app.js` | Every page | Starts Alpine, theme, confirm dialog, back links, `/` search shortcut, auto-submit filters; lazy-loads the two below |
| `resources/js/dashboard.js` | Dashboard only (dynamic `import()`) | Fetches `/dashboard/charts`, draws Chart.js charts, fills the table views, redraws on theme change |
| `resources/js/ai.js` | Customer page and ticket form only | `fetch()` to the AI endpoints with the CSRF token; inserts answers with `textContent` |
| `resources/js/theme.js` | Every page | Light / dark / follow the computer; `themechange` event |
| `resources/js/confirm.js` | Every page | Native `<dialog>` for any form with `data-confirm` |
| `resources/js/back.js` | Every page | "Back to …" uses `history.back()` when it is the same page, to keep the scroll position |

Vite builds `app.css` and `app.js` as entry points; `dashboard.js` (with Chart.js) and `ai.js` become
separate chunks that other pages never download.

## 2.5 Data flow examples

**Dashboard.** `GET /dashboard` renders totals and lists on the server (one `GROUP BY` for ticket
statuses, scoped counts for follow-ups). The page then calls `GET /dashboard/charts`, which returns
two series as JSON; `dashboard.js` draws them after the data and the Inter font are both ready.

**CSV report.** `GET /reports/tickets/csv?status=open&from=2026-11-01` → `ReportRequest` checks the
`export-tickets` gate and validates the filters → `TicketReport` builds the query → Laravel Excel
reads it with `FromQuery` in chunks, maps each row through `safeCell()` and streams a UTF-8 CSV with
a BOM.

**AI summary.** `POST /customers/{id}/ai-summary` (rate-limited) → `CustomerInsights` builds the
history text (no ID number, phone, email or address), hashes it, returns the cached answer if the
hash matches, otherwise calls Ollama with a JSON schema, validates the fields and caches for 12 hours.
On any failure the endpoint returns 503 with a message and the page carries on without AI.
