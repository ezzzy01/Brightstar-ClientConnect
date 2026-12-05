# ClientConnect: guide for AI coding agents and new developers

ClientConnect is a small CRM (customers, interactions, helpdesk tickets, reports, a dashboard and an
optional local AI helper) built with Laravel 13, MySQL 8.4, Blade, Tailwind CSS, Alpine.js and Chart.js.
Everything runs in Docker: don't install PHP, Composer, MySQL or Node on the host.

## Run it

- `docker compose up -d`, then open http://localhost:8000. The first start installs packages, creates
  the app key, migrates and seeds demo data (`docker/app/start.sh`).
- Demo logins, password `password`: `admin@`, `support@`, `user@` (Staff) and `new@` (waiting for
  approval), all `@clientconnect.test`.
- Emails the app sends: Mailpit at http://localhost:8025/mailpit/ (login `MAILPIT_USER` / `MAILPIT_PASSWORD`).
- Sharing a running copy over HTTPS: `compose.public.yaml` (README, "Share it over the internet").
- Optional AI: Ollama on the host with `qwen3:8b`, `AI_ENABLED=true`, and the `ollama-bridge` Compose
  profile with `OLLAMA_BRIDGE_KEY` set. Without it the app works and the AI buttons say it's off.

## Before every commit

```bash
docker compose exec app php artisan test     # every test must pass (SQLite in memory, a few seconds)
docker compose exec app vendor/bin/pint      # Laravel code style
```

GitHub Actions runs `pint --test` and the tests on every push (`.github/workflows/tests.yml`).
The `node` container runs Vite with hot reload; `npm run build` must keep working.

## Documentation

Full reference in `docs/` (architecture, data model, routes, authorization, setup, deployment,
testing, security, user guide, decisions). Update it when behaviour, setup or permissions change.

## Where things are

| What | Where |
|---|---|
| Routes | `routes/web.php`, sign-in routes in `routes/auth.php` |
| Controllers (thin) | `app/Http/Controllers` |
| Validation and permission per form | `app/Http/Requests`: `authorize()` runs first, then `rules()` |
| Permissions | `app/Policies` per model; gates in `app/Providers/AppServiceProvider.php` |
| Middleware | `app/Http/Middleware`: approval check, security headers (registered in `bootstrap/app.php`) |
| Fixed lists | `app/Enums`: role, interaction type, ticket status and priority, with labels and badge colours |
| Reports and exports | `app/Reports`, `app/Exports` |
| Local AI | `app/Services/LocalAi.php`, `CustomerInsights.php`, `TicketTriage.php` |
| Page shell | `resources/views/layouts/app.blade.php` + `topbar.blade.php`; sidebar links and counts in `app/View/Components/Sidebar.php`; page titles in `<x-page-header>` |
| Error pages | `resources/views/errors`: their own layout, which reads no session or database, so they work signed out and when MySQL is down |
| Search (top bar) | `app/Http/Controllers/SearchController.php`, reusing `Customer::search()` and `Ticket::filter()` |
| Views and styles | `resources/views` (Blade), colour tokens and `.btn` / `.card` / `.chip` in `resources/css/app.css` |
| Icons | `<x-icon name="tickets" />` (`resources/views/components/icon.blade.php`) |
| Front-end scripts | `resources/js`: `theme.js` (light / dark / auto), `confirm.js` (the "Are you sure?" dialog); `dashboard.js` and `ai.js` load only on the pages that use them |
| Tests | `tests/Feature`, with factory states (`role()`, `pending()`, `status()`, `followUp()`) |

## Conventions

- Controllers stay thin. A FormRequest authorizes and validates; models hold scopes, casts and events.
- Every permission is checked on the server (policy, gate or `can:` middleware). `@can` in Blade
  only hides buttons.
- A new column needs a migration, and goes in `#[Fillable]` only if a form may set it. `role`,
  `approved_at`, `created_by` and `user_id` are never fillable.
- Lists eager-load what they show (`with()`). The test suite runs Eloquent strict mode, so a lazy
  load in a loop fails the tests.
- Date filters are plain ranges on the column (`where('col', '<', $day)`), not `whereDate()`, so
  MySQL can use the index.
- Options live in the enums (stored as strings), never repeated in views.
- Colours come from the tokens (`bg-surface`, `text-ink`, `text-brand-text` ...), never raw hex values, so
  dark mode keeps working. `dark:` classes apply when `<html>` has the `dark` class. Buttons use `.btn`
  with `.btn-primary` (black), `.btn-secondary` or `.btn-danger`.
- Blade output uses `{{ }}`; no `{!! !!}`. JavaScript inserts text with `textContent`, never `innerHTML`.
- Each page sets `<x-slot name="title">` and starts its header with `<x-page-header>`: the page's one h1
  (LayoutTest checks every page's title and heading order). Pass database values with `:` (`:heading="$customer->name"`).
- A form that deletes something gets `data-confirm="..."`, which opens the app's own dialog. No inline
  `onclick` / `onsubmit` handlers in views (a test checks), so a Content-Security-Policy stays possible.
- AI answers are suggestions: validate them in PHP, label them as AI-generated, and never let the
  model write to the database.
- Ask the owner before adding a Composer or npm package.

## Sensitive data

- IC numbers (`customers.id_number`) contain a date of birth. Only admins see them in full (gate
  `view-sensitive-data`, component `<x-id-number>`); everyone else sees the last 4 characters.
- Only admins change a saved IC number (`CustomerRequest` excludes the field for anyone else), and
  only admins search by IC number, and only in full (`Customer::search($term, $includeIdNumber)`):
  for anyone else a match would confirm a guessed number.
- The ID-number uniqueness check answers "does someone have this?", so `CustomerRequest` gives a
  non-admin 30 ID-number checks an hour, then refuses every ID number (logged, never the number).
- `id_number` is `#[Hidden]`: keep it out of JSON, logs, AI prompts and anything non-admins download.
- The customer export (every IC number, phone and address) is admin-only (gate `export-customers`).
- The AI runs locally through Ollama on purpose, so customer data never leaves the server. Don't
  add calls to cloud AI services.
- Never commit `.env`, keys or real customer data. Demo data comes from the seeders.
