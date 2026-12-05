# 11. Design decisions

Architecture decision records (ADRs): the context, the decision, and what it costs. Status of all:
**accepted**.

## 11.1 Server-rendered Blade instead of a SPA

- **Context.** Mostly forms and tables, small team, the brief allows either.
- **Decision.** Laravel + Blade, with Alpine.js and `fetch()` only where a page must update in place
  (charts, AI).
- **Consequences.** One codebase, one place for validation and permissions, fast first paint, works
  before JavaScript loads. A future mobile app would need API routes (Sanctum); policies, Form Requests
  and models are reusable for that.

## 11.2 Docker Compose for development

- **Context.** The reviewer must run the app quickly on any machine.
- **Decision.** Containers for PHP, MySQL, Node, Mailpit; `start.sh` sets up a fresh clone.
- **Consequences.** One command, same versions everywhere. `php artisan serve` is a development server;
  production needs PHP-FPM (see [7.4](07-deployment-and-operations.md)).

## 11.3 Laravel Breeze for authentication

- **Context.** The brief asks for Laravel's scaffolding.
- **Decision.** Breeze (Blade), extended with `MustVerifyEmail` and an approval step.
- **Consequences.** Maintained, tested auth code (throttling, hashing, session regeneration). Views were
  restyled; the controllers stay Breeze's.

## 11.4 Enums stored as strings, not MySQL ENUM columns

- **Context.** Status, priority, type and role have fixed values.
- **Decision.** `varchar` columns cast to PHP backed enums; `Rule::enum` for validation.
- **Consequences.** Adding a value is a code change, not an `ALTER TABLE`; tests run on SQLite, which has
  no ENUM type; labels, colours and sort order live with the values. The database itself doesn't
  reject an unknown value; all writes go through validated code.

## 11.5 New accounts need email verification and admin approval

- **Context.** Open registration is in the brief, but a CRM holds personal data.
- **Decision.** Sign-up is open; access starts only after verification and approval.
- **Consequences.** A manager must approve each person (one click, emailed on approval). Pending users
  can still manage or delete their own account.

## 11.6 Authorization with policies and gates, checked on the server

- **Decision.** Policies per model with an admin `before()`, except `UserPolicy` (no admin bypass, so an
  admin can't remove their own access); gates for exports and sensitive data; Form Requests call the
  policy in `authorize()` before validating.
- **Consequences.** Each rule exists once and is tested for the 403 case. Blade `@can` is cosmetic.

## 11.7 One Report class feeds the preview, CSV and PDF

- **Context.** Three outputs with the same filters would drift apart.
- **Decision.** Abstract `Report` (query, headings, row, summary, date range); `CustomerReport`,
  `TicketReport`; Laravel Excel `FromQuery` for CSV, dompdf for PDF.
- **Consequences.** Outputs always agree; a new report is one class. The PDF is capped at 500 rows;
  the CSV streams any size.

## 11.8 Filters as query scopes, reused everywhere

- **Decision.** `Customer::search()` and `Ticket::filter()` serve the lists, the reports and the global search.
- **Consequences.** Rules such as "only admins search by ID number" are enforced in every entry point.

## 11.9 ID numbers: masked, admin-only, rate-limited

- **Context.** MyKad numbers encode the date of birth; any "found / not found" answer can confirm a guess.
- **Decision.** Masking for non-admins; admin-only full-number search; excluded from non-admin edits;
  30 uniqueness checks per hour for non-admins; `#[Hidden]` on the model.
- **Consequences.** Staff can still add customers and fill a missing ID number. Very heavy legitimate
  use by one staff member would hit the hourly limit (the message says to save without the number or
  ask a manager).

## 11.10 Local AI through Ollama, suggestions only

- **Context.** The business worries about data leaving the company; the role is AI-focused.
- **Decision.** A local model (`qwen3:8b`) with JSON-schema output, minimal data in prompts, caching by
  content hash, rate limiting, and no database writes by the AI.
- **Consequences.** No customer data goes to a cloud service; quality depends on the local model; a GPU
  helps. The feature is optional and off by default.

## 11.11 Charts loaded after the page

- **Decision.** Numbers and lists render on the server; chart data comes from a JSON endpoint; Chart.js
  is a separate chunk loaded only on the dashboard.
- **Consequences.** Fast dashboard; other pages never download Chart.js. Weekly grouping happens in
  PHP so the same code runs on SQLite in tests; for very large tables it should move into SQL.

## 11.12 Designed for non-technical users

- **Context.** Shop staff, some older and not comfortable with computers.
- **Decision.** Every control has words (no icon-only buttons), a labelled **Back** button instead of
  relying on the browser, filters that apply on choosing, plain wording, dangerous actions on the edit
  page behind a clear question, phone cards instead of wide tables.
- **Consequences.** Slightly more text on screen; fewer support questions. The Back button reads the
  `Referer` header per tab, restricted to known pages, with a parent-page fallback.

## 11.13 Public demo through one HTTPS address

- **Decision.** `compose.public.yaml` overlays debug off, built assets and restart policies; a Caddy
  entry on port 8088 serves the CRM at `/` and Mailpit at `/mailpit/` behind its sign-in.
- **Consequences.** One link to share. Laravel must trust the proxy's forwarded headers (limited to the
  Docker network and to `For`/`Proto`), and Caddy fixes the `Host` header to prevent poisoned links.
