# ClientConnect CRM

[![Tests](https://github.com/ezzzy01/Brightstar-ClientConnect/actions/workflows/tests.yml/badge.svg)](https://github.com/ezzzy01/Brightstar-ClientConnect/actions/workflows/tests.yml)

A customer relationship manager for a computer retailer, built with **Laravel 13**, **MySQL 8.4**
and **Tailwind CSS**. Staff keep customer records, log calls, emails, meetings and WhatsApp
messages, run a helpdesk ticket queue, download CSV / PDF reports and see a dashboard. An optional
**local AI model** summarises a customer's history and suggests ticket priorities, without sending
customer data to a cloud service.

> Built as the technical take-home for **Brightstar**, in Brightstar's colours. The Brightstar name and
> logo (`public/img/brand/`) belong to Brightstar and are used only for this demo; this is not an
> official Brightstar product. All customer data is made up.

![Dashboard](docs/screenshots/dashboard.png)

## Contents

- [Quick start](#quick-start)
- [Full documentation](#full-documentation)
- [Features](#features)
- [Who can do what](#who-can-do-what)
- [AI helpers](#ai-helpers-local-model-optional)
- [Design: Brightstar theme and dark mode](#design-brightstar-theme-and-dark-mode)
- [Libraries and their setup](#libraries-and-their-setup)
- [How it's built](#how-its-built)
- [Security](#security)
- [Tests](#tests)
- [Useful commands](#useful-commands)

## Quick start

You only need **Docker** (with Docker Compose). PHP, Composer, MySQL and Node all run in containers.

```bash
git clone <this repo> clientconnect-crm
cd clientconnect-crm
cp .env.example .env          # change DB_PASSWORD / DB_ROOT_PASSWORD if you like
docker compose up -d --build
```

The first start takes a few minutes: it installs the PHP and Node packages, creates the app key,
builds the database and adds demo data. Follow it with `docker compose logs -f app` and wait for
`Server running`. Then open **http://localhost:8000**.

| Container | What it does | Address |
|---|---|---|
| `app` | PHP 8.4 running Laravel | http://localhost:8000 |
| `mysql` | MySQL 8.4 (data kept in a Docker volume) | localhost:3307 |
| `node` | Vite: builds Tailwind CSS, reloads the page when files change | localhost:5173 |
| `mailpit` | Catches every email the app sends (password reset, verification, approval) | (behind the gate) |
| `mailpit-gate` | Sign-in page in front of Mailpit, in the same theme. Login: `MAILPIT_USER` / `MAILPIT_PASSWORD` from `.env`; sign out at `/_gate/logout` | http://localhost:8025/mailpit/ |
| `ollama-bridge` | Optional, Linux only: lets the app reach a local Ollama ([details](#ai-helpers-local-model-optional)) | 172.17.0.1:11434 |

### Demo accounts

All use the password **`password`**.

| Email | Role |
|---|---|
| admin@clientconnect.test | Admin |
| support@clientconnect.test, support2@clientconnect.test | Support |
| user@clientconnect.test | Staff |
| new@clientconnect.test | Signed up, waiting for approval (shows the approval flow) |

The demo data is 60 customers, about 150 interactions and 40 tickets, generated with Malaysian names,
MyKad-style ID numbers and +60 phone numbers. None of it is real.
Start again from fresh demo data with `docker compose exec app php artisan migrate:fresh --seed`.

### Share it over the internet (optional)

To let someone try the app from their own computer, run it in "public" mode and put any HTTPS proxy
in front of port 8088. One address then serves the CRM at `/` and the Mailpit inbox at `/mailpit/`
(still behind its own sign-in), so sign-up and password-reset emails can be read too.

```bash
echo "PUBLIC_HOST=myhost.tailnet.ts.net:10000" >> .env           # the address people will use
docker compose stop node && rm -f public/hot                   # stop the Vite dev server
docker compose run --rm --no-deps node npm run build           # CSS/JS as built files
docker compose -f compose.yaml -f compose.public.yaml up -d    # debug off, restarts after a reboot
tailscale funnel --bg --https=10000 http://127.0.0.1:8088      # e.g. Tailscale Funnel
```

`compose.public.yaml` turns off detailed error pages (`APP_DEBUG=false`), starts the containers
again after a restart and leaves out the Vite dev server, which only this computer can reach.
Laravel trusts the `X-Forwarded-*` headers only from the Docker network (`bootstrap/app.php`), so
links and forms use `https`. The demo accounts above work for anyone who has the address: share it
only with people you'd give them to, and reset the data afterwards. Back to coding:
`docker compose up -d` (starts the dev server again); stop sharing with `tailscale funnel --https=10000 off`.

## Full documentation

This README is the short version. The [`docs/`](docs/README.md) folder is the full engineering
documentation:

| Document | Contents |
|---|---|
| [Overview and requirements](docs/01-overview.md) | Scope, roles, requirements traceability to the brief, glossary |
| [Architecture](docs/02-architecture.md) | Containers, request lifecycle, back-end layers and patterns, front-end modules |
| [Data model](docs/03-data-model.md) | Every table and column, indexes, relationships, delete rules, enums, scopes |
| [Routes and endpoints](docs/04-routes-and-endpoints.md) | Every route with middleware and authorization; JSON endpoint formats and status codes |
| [Authorization](docs/05-authorization.md) | Permission matrix, policies, gates, ID-number rules, mass assignment |
| [Setup and configuration](docs/06-setup-and-configuration.md) | Install with or without Docker, all environment variables, AI setup, troubleshooting |
| [Deployment and operations](docs/07-deployment-and-operations.md) | Public demo mode, backups, logs, production checklist |
| [Testing and quality](docs/08-testing-and-quality.md) | Test strategy, every suite, CI, code rules, definition of done |
| [Security](docs/09-security.md) | OWASP-mapped controls, headers, known limits |
| [User guide](docs/10-user-guide.md) | How staff use each screen, by task |
| [Design decisions](docs/11-design-decisions.md) | 13 architecture decision records with trade-offs |

## Features

**Accounts** (Laravel Breeze): register, log in, forgot / reset password, profile. New sign-ups must
verify their email and then wait for an admin to approve them and choose their role.

![Sign-in page](docs/screenshots/login.png)

**Customers**: add, edit, view and delete customers (name, email, ID number, phone, address,
notes). Search by name, email or phone (admins also by a full ID number), sort, paginate. Each list row shows the last contact.
ID numbers are masked for everyone except admins (`••••••-••-5678`).

**Interactions**: log a phone call, email, meeting or WhatsApp message on a customer, with date,
notes and an optional follow-up date. The customer page shows the history as a timeline. The
Interactions page lists everything, with filters for type, customer and follow-ups that are due or open.

![Customer page with AI summary and timeline](docs/screenshots/customer.png)

**Helpdesk tickets**: tickets per customer with title, description, status (open, in progress,
resolved, closed), priority (low, medium, high) and an assignee from the support team. Status tabs
with counts, filters (priority, assignee, "assigned to me", unassigned, title or customer name),
sorting by priority. The time a ticket was resolved is recorded automatically.

![Tickets](docs/screenshots/tickets.png)

**Reports**: customer and ticket reports with filters (date range, status, priority, assignee,
search, customers with active tickets / never contacted), a summary and a preview, then
**Download CSV** (every row, UTF-8 for Excel) or **Download PDF** (A4 landscape).

![Reports](docs/screenshots/reports.png)

**Dashboard**: totals (customers; active tickets, split into open and in progress; pending follow-ups,
with how many are overdue or due today; interactions this week), two charts (interactions per week by
type; active tickets by status, split by priority), each with a table view, and lists that follow your
role: your own follow-ups, your ticket queue if you're on the support team, the latest interactions.

**User management** (admins): approve sign-ups, change roles, revoke access, delete accounts.

![User management](docs/screenshots/users.png)

## Who can do what

Rules live in `app/Policies` and `app/Providers/AppServiceProvider.php`. Anything not allowed answers
**403 Forbidden**, and buttons you can't use are hidden.

| Action | Admin | Support | Staff |
|---|---|---|---|
| View customers, interactions, tickets | ✓ | ✓ | ✓ |
| Add / edit customers, log interactions, report tickets | ✓ | ✓ | ✓ |
| See a customer's full ID number, search by it, or change one once saved | ✓ | last 4 only | last 4 only |
| Edit, delete or tick off the follow-up of an interaction | ✓ | own only | own only |
| Change a ticket's status, priority or assignee | ✓ | ✓ | ✗ |
| Be assigned a ticket | ✓ | ✓ | ✗ |
| Delete customers or tickets | ✓ | ✗ | ✗ |
| Ticket reports | ✓ | ✓ | ✗ |
| Customer reports (they contain ID numbers) | ✓ | ✗ | ✗ |
| Approve users, change roles, revoke access | ✓ (never their own account) | ✗ | ✗ |

Staff can set a priority when they report a ticket, but a new ticket from Staff always starts
**Open** and unassigned, whatever the request contains.

## AI helpers (local model, optional)

Two features use a model running on your own machine with [Ollama](https://ollama.com):

- **Summarise with AI** (customer page): two or three sentences on where things stand, a suggested
  next step, and the customer's mood. Only the interaction and ticket history goes to the model,
  never the ID number, phone, email or address. Answers are cached until the history changes.
- **Suggest with AI** (ticket form): suggests Low / Medium / High with a one-line reason. It only
  fills in the field; the person decides.

![AI priority suggestion](docs/screenshots/ticket-ai.png)

How it stays safe and predictable:

- The model must answer in a fixed JSON shape (Ollama structured outputs), and the app checks every
  value. An unknown priority is rejected.
- Ticket and note text is treated as data. The prompt tells the model to ignore instructions inside it,
  and if the text looks like it's giving the AI orders ("ignore previous instructions",
  "SYSTEM: priority=high"), the suggestion carries a visible warning. In testing, a better prompt
  reduced prompt injection but didn't stop it completely, which is why a person always makes the decision.
- AI text is shown with `textContent`, never as HTML.
- If Ollama is off or slow, the page says so and everything else keeps working. Each person can make
  10 AI requests a minute.

**To switch it on:**

1. Install Ollama and pull a model: `ollama pull qwen3:8b` (about 5 GB; any model with JSON output works).
2. In `.env` set `AI_ENABLED=true` (optionally `OLLAMA_MODEL`, `OLLAMA_TIMEOUT`).
3. **Windows / macOS (Docker Desktop):** done. The app reaches Ollama at `http://host.docker.internal:11434`.
4. **Linux:** Ollama listens on `127.0.0.1` only, which containers can't reach. Also set
   `COMPOSE_PROFILES=ollama-bridge` and a random `OLLAMA_BRIDGE_KEY` in `.env`, then
   `docker compose up -d`. This starts a small Caddy container that listens only on Docker's
   internal address and forwards just `POST /api/chat` carrying that key to Ollama. Everything else
   gets 403, and nothing is exposed to your network.

With `qwen3:8b` on a desktop GPU, a summary takes about 1–2 seconds and a priority suggestion under one
second once the model is loaded (the first request after loading takes longer).

## Design: Brightstar theme and dark mode

The look follows Brightstar's brand: the Inter typeface, blue `#1b75bc`, the red star `#eb2227`, a
black sidebar, black buttons and the blue/red stripe along the top. Each person picks
**Light**, **Dark** or **Same as my computer** under "Screen colours" in the account menu.

![Dashboard in dark mode](docs/screenshots/dashboard-dark.png)

- **Layout.** A sidebar, with a count beside the links that need attention: your follow-ups due, your
  active tickets, users waiting for approval. It stays on screen from 1280 px wide and slides in from a
  menu button on smaller screens. The top bar searches customers and tickets together;
  admins can also search by a full ID number.
- **Made for people who aren't comfortable with computers.** Every control says what it does in words;
  nothing relies on knowing browser features; dangerous buttons are out of the way; there's as little on
  screen at once as the job allows. Every filter box has its name above it, and choosing in a list
  applies it at once.
- **Every page starts the same way** (`<x-page-header>`): a red-star label, or on a page inside another a
  "← Back to …" button, then the page's one heading and its buttons. Back goes to where you came from
  (the filtered interaction log, say), or else to the parent page. Delete sits at the bottom of the edit
  page, asks first in the app's own dialog, and says what goes with it: deleting a customer also deletes
  their interactions and tickets.
- **Error pages** (403, 404, 419, 429, 500, 503) have their own layout that needs no session or
  database, so they still work for someone signed out or while MySQL is down. A 500 page never shows
  the error itself; that goes to the log.
- **Design tokens.** Every colour is defined once in `resources/css/app.css` as a CSS variable with a
  light and a dark value. `tailwind.config.js` turns them into classes (`bg-surface`, `text-ink`,
  `bg-brand`, `text-star`, `bg-good-soft` ...), and screens use only those names. Dark mode is the
  same pages with different variable values. Repeated pieces (`.card`, `.btn-primary`, `.chip`, `.field`)
  are defined once in the same file.
- **No flash of the wrong theme.** A few lines in `<head>` add the `dark` class to `<html>` before the
  page draws, from the saved choice (localStorage) or the computer's setting. `resources/js/theme.js`
  then handles the switch, the computer changing mode, and other open tabs.
- **Inter is bundled** in `resources/fonts` (SIL Open Font License): no font CDN, and it works offline.
- **Charts** have their own light and dark palettes, checked with a colour-blindness validator. They
  read the text and grid colours from the tokens, and redraw when the theme changes while the page is open.
- **Accessibility check.** Every page was checked at 1440, 1024, 768 and 390 px wide (dark mode
  changes only colours): no sideways scrolling, no text under 12 px, and every button, input and link
  meets the WCAG 2.2 minimum target size (24 px, or enough space around it). Each page has one h1 and
  a browser-tab title (a test checks both). Each chart also has a table view.
- The PDF report keeps a light print style, with the stripe and logo.

## Libraries and their setup

Composer and npm install everything below when the containers start (`docker/app/start.sh`); none of
them needs a published config file or an extra system package.

| Library | Version | Used for | Setup notes |
|---|---|---|---|
| [Laravel Breeze](https://github.com/laravel/breeze) | 2.4 | Sign-up, sign-in, password reset, email verification (Blade + Tailwind) | Installed once with `php artisan breeze:install blade`; its views were then restyled |
| [Laravel Excel](https://laravel-excel.com) (`maatwebsite/excel`) | 4.0 | CSV reports | `app/Exports/ReportExport.php` uses `FromQuery` (streams rows in chunks, so a big report doesn't fill memory), `WithHeadings`, `WithMapping` and `WithCustomCsvSettings` (UTF-8 BOM so Excel shows Malay and Chinese names correctly). Default config, so no `vendor:publish` |
| [dompdf](https://github.com/barryvdh/laravel-dompdf) (`barryvdh/laravel-dompdf`) | 3.1 | PDF reports | `Pdf::loadView('reports.pdf', …)` in `ReportController`, A4 landscape. The PDF uses the DejaVu Sans font that ships with dompdf (it covers more characters than the default) and embeds the logo as base64, so dompdf never fetches files over the network (`isRemoteEnabled` stays off). Default config |
| [Chart.js](https://www.chartjs.org) | 4.6 | Dashboard charts | npm package, bundled by Vite into a separate file that only the dashboard loads. Each chart has a "View as table" fallback |
| [Alpine.js](https://alpinejs.dev) | 3 | Menus, the colour choice, small interactions | Comes with Breeze |
| [Tailwind CSS](https://tailwindcss.com) | 3 | Styling | `tailwind.config.js` maps the design tokens to classes; `@tailwindcss/forms` styles the inputs |

Without Docker, the same setup is: `composer install`, `npm install && npm run build`, then
`php artisan key:generate` and `php artisan migrate --seed` against a MySQL database set in `.env`.

## How it's built

| Part | Where | Notes |
|---|---|---|
| Routes | `routes/web.php` | Resource routes; all CRM pages behind `auth`, `verified` and `approved` |
| Controllers | `app/Http/Controllers` | One per area; `Admin/UserController` for user management |
| Validation | `app/Http/Requests` | Form requests: `authorize()` asks the policy, `rules()` validates |
| Models | `app/Models` | Eloquent relationships, query scopes (`search`, `filter`, `followUpDue`, `active`) |
| Enums | `app/Enums` | Role, interaction type, ticket status and priority, with labels and badge colours |
| Permissions | `app/Policies`, `AppServiceProvider` | Policies per record, gates for reports, an `approved` middleware |
| Reports | `app/Reports`, `app/Exports` | One class per report feeds the preview, the CSV and the PDF |
| AI | `app/Services` | `LocalAi` (Ollama client), `CustomerInsights`, `TicketTriage` |
| Views | `resources/views` | Blade + Tailwind, Breeze components |
| JavaScript | `resources/js` | Alpine (Breeze), `dashboard.js` (Chart.js), `ai.js`; both loaded only on pages that use them |
| Database | `database/migrations`, `database/seeders` | Foreign keys with explicit delete rules, indexes for the common queries |
| Docker | `Dockerfile`, `compose.yaml`, `docker/` | `docker/app/start.sh` sets up a fresh clone automatically |

**Database**

```
users ─┬─< customers.created_by        (set NULL if the user is deleted)
       ├─< interactions.user_id        (set NULL)
       ├─< tickets.assigned_to         (set NULL)
       └─< tickets.created_by          (set NULL)
customers ─┬─< interactions.customer_id (CASCADE: deleting a customer deletes its interactions)
           └─< tickets.customer_id      (CASCADE)
```

A few decisions, and why:

- **Enums instead of strings** for roles, types, statuses and priorities, so the form options,
  validation (`Rule::enum`), labels and colours all come from one place.
- **Not fillable on purpose:** `role`, `approved_at`, `created_by`, `user_id` and `customer_id` are set
  by the controller from the logged-in user or the URL, so a form can't fake who did something.
- **Indexes** on what the screens filter and sort by: customer name and phone; `(customer_id, occurred_at)`
  for the timeline; `(status, priority)` and `(assigned_to, status)` for tickets; follow-up dates.
- **Eager loading** on every list (`with(...)`), with a test that checks the query count doesn't grow with
  the rows. The test suite also runs Eloquent **strict mode**, so a lazy load in a loop fails the tests.
- **Date filters as plain ranges** (`follow_up_on < tomorrow`), not `whereDate()`, which wraps the column in
  `DATE()` and stops MySQL using its index. `EXPLAIN` on the follow-ups query: a full scan of all 199 rows
  before, an index range reading 6 rows after.
- **Charts load after the page** with `fetch()` from a JSON endpoint, so the numbers and lists appear at once.
  The chart colours were checked for colour-blind readers.

## Security

- Laravel's CSRF protection on every form; every query uses bindings (no SQL built from user input).
- Authorization in policies, enforced on the server; the IDOR case (changing an id in the URL to edit
  someone else's note) is covered by a test.
- Email verification plus admin approval before anyone sees customer data.
- CSV export escapes cells that start with `=`, `+`, `-` or `@`, so Excel never runs them as formulas.
- Customer reports (bulk ID numbers) are admin-only.
- ID numbers (MyKad numbers contain a date of birth): admins see them in full, Support and Staff see the
  last 4. Only an admin can change a saved one (the server drops the field for anyone else, even from a
  hand-made request), only admins can search by ID number, and only in full (for anyone who sees just
  the last 4, a match would confirm a guessed number), and the model hides `id_number` from JSON.
- The customer form can't be used to guess ID numbers either. Every ID number typed in asks "does
  someone have this?" ("Another customer already has this ID number" answers it, even on a form left
  invalid on purpose), so a non-admin gets 30 ID-number checks an hour; after that every ID number is
  refused, taken or not. Refusals and "already taken" answers are logged (who, never the number).
- Security headers on every response (`app/Http/Middleware/SecurityHeaders.php`): `X-Frame-Options: DENY`,
  `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin` and a
  `Permissions-Policy` that refuses the camera, microphone and location.
- No raw `{!! !!}` output in any view; the JavaScript inserts text with `textContent`, never `innerHTML`.
- `composer audit` and `npm audit` report no known vulnerabilities (checked 4 Dec 2026).
- AI: data minimisation in prompts, structured output that is validated, a prompt-injection warning,
  rate limiting, and a locked-down bridge to Ollama.

## Tests

```bash
docker compose exec app php artisan test
```

144 tests (143 feature tests and Laravel's example unit test) cover authentication and approval, every
permission rule (including the 403 cases), the ID-number rules, customer / interaction / ticket CRUD and
filters, reports (CSV content, filters, formula escaping, PDF), dashboard data, the search, the page
layout (links per role, page titles, heading order, no inline JavaScript), the error pages, security
headers and the AI features. The AI tests use `Http::fake()` in place of Ollama, so they run without a model.

GitHub Actions runs Pint (Laravel's code style) and the whole test suite on every push
(`.github/workflows/tests.yml`); the badge at the top shows the result.

## Useful commands

```bash
docker compose up -d                                    # start
docker compose down                                     # stop (data kept)
docker compose down -v                                  # stop and delete the database
docker compose exec app php artisan migrate:fresh --seed  # fresh demo data
docker compose exec app php artisan test                # run the tests
docker compose exec app vendor/bin/pint                 # fix code style
docker compose logs -f app                              # watch the app's log
```

`AGENTS.md` is the project guide for AI coding agents and new developers: how to run and test the app,
where things are, the conventions and the sensitive-data rules. `CLAUDE.md` points to it.
