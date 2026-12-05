# 4. Routes and endpoints

All routes are in `routes/web.php` (CRM) and `routes/auth.php` (Breeze). List them with
`docker compose exec app php artisan route:list --except-vendor`.

**Middleware shorthand:** **CRM** = `auth`, `verified`, `approved`. Every route also has the `web`
group (session, cookies, CSRF on non-GET requests).

## 4.1 Accounts (Laravel Breeze)

| Method | URI | Name | Middleware | Notes |
|---|---|---|---|---|
| GET, POST | `/register` | `register` | `guest` | New accounts start as role `user`, not approved |
| GET, POST | `/login` | `login` | `guest` | 5 failed tries per email + IP, then a wait |
| POST | `/logout` | `logout` | `auth` | Invalidates the session |
| GET, POST | `/forgot-password` | `password.request`, `password.email` | `guest` | Sends a reset link (to Mailpit in development) |
| GET | `/reset-password/{token}` | `password.reset` | `guest` | |
| POST | `/reset-password` | `password.store` | `guest` | |
| GET | `/verify-email` | `verification.notice` | `auth` | |
| GET | `/verify-email/{id}/{hash}` | `verification.verify` | `auth`, `signed`, `throttle:6,1` | Signed URL from the email |
| POST | `/email/verification-notification` | `verification.send` | `auth`, `throttle:6,1` | Resend |
| GET, POST | `/confirm-password` | `password.confirm` | `auth` | |
| PUT | `/password` | `password.update` | `auth` | Change password from the profile |
| GET, PATCH, DELETE | `/profile` | `profile.edit`, `.update`, `.destroy` | `auth` | Open to accounts still waiting for approval |
| GET | `/pending` | `pending` | `auth`, `verified` | "Waiting for approval"; redirects to the dashboard once approved |

## 4.2 CRM pages

| Method | URI | Name | Controller | Extra authorization |
|---|---|---|---|---|
| GET | `/` | | redirect to `/dashboard` | |
| GET | `/dashboard` | `dashboard` | `DashboardController@index` | Lists scoped by role |
| GET | `/dashboard/charts` | `dashboard.charts` | `DashboardController@charts` | JSON, see 4.4 |
| GET | `/search?q=` | `search` | `SearchController` (invokable) | ID-number search only with gate `view-sensitive-data` |
| GET | `/customers` | `customers.index` | `CustomerController@index` | `?q=`, `?sort=name\|newest` |
| GET | `/customers/create` | `customers.create` | `@create` | |
| POST | `/customers` | `customers.store` | `@store` | `CustomerRequest` → `CustomerPolicy@create` |
| GET | `/customers/{customer}` | `customers.show` | `@show` | |
| GET | `/customers/{customer}/edit` | `customers.edit` | `@edit` | |
| PUT/PATCH | `/customers/{customer}` | `customers.update` | `@update` | `CustomerRequest` → `CustomerPolicy@update` |
| DELETE | `/customers/{customer}` | `customers.destroy` | `@destroy` | `CustomerPolicy@delete` (admin) |
| POST | `/customers/{customer}/interactions` | `customers.interactions.store` | `InteractionController@store` | |
| GET | `/interactions` | `interactions.index` | `@index` | `?type=`, `?customer=`, `?follow_up=due\|pending` |
| GET | `/interactions/{interaction}/edit` | `interactions.edit` | `@edit` | `InteractionPolicy@update` (author or admin) |
| PUT/PATCH | `/interactions/{interaction}` | `interactions.update` | `@update` | same |
| DELETE | `/interactions/{interaction}` | `interactions.destroy` | `@destroy` | `InteractionPolicy@delete` |
| PATCH | `/interactions/{interaction}/follow-up` | `interactions.follow-up` | `@completeFollowUp` | `InteractionPolicy@completeFollowUp` |
| GET | `/tickets` | `tickets.index` | `TicketController@index` | `?status=`, `?priority=`, `?assigned=`, `?q=`, `?sort=priority\|newest\|oldest` |
| GET | `/tickets/create` | `tickets.create` | `@create` | `?customer=` pre-selects |
| POST | `/tickets` | `tickets.store` | `@store` | `TicketRequest`; Staff tickets forced Open + unassigned |
| GET | `/tickets/{ticket}` | `tickets.show` | `@show` | |
| GET | `/tickets/{ticket}/edit` | `tickets.edit` | `@edit` | `TicketPolicy@update` (support, admin) |
| PUT/PATCH | `/tickets/{ticket}` | `tickets.update` | `@update` | same |
| PATCH | `/tickets/{ticket}/quick` | `tickets.quick-update` | `@quickUpdate` | same; status + assignee only |
| DELETE | `/tickets/{ticket}` | `tickets.destroy` | `@destroy` | `TicketPolicy@delete` (admin) |
| GET | `/reports` | `reports.index` | `ReportController@index` | Redirects to the first report allowed |
| GET | `/reports/{type}` | `reports.show` | `@show` | `type` ∈ `customers`, `tickets`; gate `export-{type}` |
| GET | `/reports/{type}/csv` | `reports.csv` | `@csv` | same |
| GET | `/reports/{type}/pdf` | `reports.pdf` | `@pdf` | same; at most 500 rows |
| GET | `/admin/users` | `admin.users.index` | `Admin\UserController@index` | `can:viewAny,User` (admin) |
| PATCH | `/admin/users/{user}` | `admin.users.update` | `@update` | `UserPolicy@update` (admin, not self) |
| DELETE | `/admin/users/{user}` | `admin.users.destroy` | `@destroy` | `UserPolicy@delete` (admin, not self) |

## 4.3 Report filters (query string)

| Parameter | Reports | Values |
|---|---|---|
| `from`, `to` | both | Dates; `to` ≥ `from`; inclusive of both days |
| `q` | both | Text, max 100 |
| `activity` | customers | `active_tickets`, `never_contacted` |
| `status` | tickets | `open`, `in_progress`, `resolved`, `closed`, `active`, `all` |
| `priority` | tickets | `low`, `medium`, `high` |
| `assigned` | tickets | a user id, or `unassigned` |

Filters are GET parameters so a filtered report is a link that can be bookmarked or shared.

## 4.4 JSON endpoints

Called with `fetch()` by the pages. They need a signed-in, approved session; POST requests need the
`X-CSRF-TOKEN` header (from `<meta name="csrf-token">`). Errors use Laravel's JSON shape
(`{"message": ..., "errors": {...}}`) because `bootstrap/app.php` renders JSON when the request expects it.

**`GET /dashboard/charts`**

```json
{
  "interactionsPerWeek": {
    "labels": ["15 Sep", "22 Sep", "..."],
    "series": [{ "key": "call", "label": "Phone call", "data": [4, 6, "..."] }]
  },
  "activeTicketsByStatus": {
    "labels": ["Open", "In progress"],
    "series": [{ "key": "high", "label": "High", "data": [5, 4] }]
  }
}
```

**`POST /customers/{customer}/ai-summary`** (throttle `ai`: 10 per minute per user)

```json
{ "summary": "...", "next_step": "...", "sentiment": "positive|neutral|negative", "cached": false }
```

**`POST /tickets/suggest-priority`** body `{"title": "...", "description": "..."}`
(title required, max 200; description 10–10000 characters)

```json
{ "priority": "high", "label": "High", "reason": "...", "warning": null }
```

`warning` is a sentence when the ticket text looks like it is giving the AI instructions.

| Status | Meaning |
|---|---|
| 200 | Answer |
| 403 | Not allowed (policy) or account not approved |
| 419 | CSRF token missing or expired |
| 422 | Validation failed |
| 429 | More than 10 AI requests in a minute |
| 503 | AI switched off, unreachable, or returned an invalid answer; `message` says which |

## 4.5 Development-only routes

`/_gate/check`, `/_gate/login` (POST: `throttle:20,1`, plus 5 per minute per IP), `/_gate/logout`: the
sign-in page in front of Mailpit, used by the `mailpit-gate` Caddy container through `forward_auth`.
They return 404 when `MAILPIT_PASSWORD` is not set. `/up` is Laravel's health check.
