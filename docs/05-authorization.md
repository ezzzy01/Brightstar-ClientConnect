# 5. Authorization

## 5.1 Layers

Access is decided on the server, in this order:

| Layer | Where | Answers |
|---|---|---|
| Authentication | `auth` middleware (Breeze) | Are you signed in? |
| Email verification | `verified` middleware, `User implements MustVerifyEmail` | Is the email address yours? |
| Approval | `approved` middleware (`EnsureUserIsApproved`) | Has an admin let you in? Page → `/pending`; JSON → 403 |
| Route gate | `can:viewAny,App\Models\User` on `/admin/*` | Admin area at all? |
| Policy (per record) | `app/Policies/*`, called from Form Requests or `Gate::authorize()` | May you do this to this record? |
| Gate (not per record) | `AppServiceProvider::boot()` | Exports, sensitive data, reports menu |
| Field rules | `CustomerRequest::rules()`, `TicketRequest::ticketData()` | Which fields may you set? |

`@can` in Blade only hides buttons; every action is checked again on the server.

## 5.2 Permission matrix

| Action | Admin | Support | Staff |
|---|---|---|---|
| View customers, interactions, tickets, dashboard, search | ✓ | ✓ | ✓ |
| Add / edit customers | ✓ | ✓ | ✓ |
| See a full ID number, search by it, change a saved one | ✓ | last 4 only | last 4 only |
| Delete customers | ✓ | ✗ | ✗ |
| Log interactions | ✓ | ✓ | ✓ |
| Edit, delete, mark follow-up done on an interaction | ✓ any | own only | own only |
| Report (create) a ticket | ✓ | ✓ | ✓ (forced Open + unassigned) |
| Change ticket status, priority, assignee; edit ticket | ✓ | ✓ | ✗ |
| Be assigned a ticket | ✓ | ✓ | ✗ |
| Delete tickets | ✓ | ✗ | ✗ |
| Ticket report (preview, CSV, PDF) | ✓ | ✓ | ✗ |
| Customer report (contains ID numbers) | ✓ | ✗ | ✗ |
| Manage users: approve, change role, revoke, delete | ✓ (never own account) | ✗ | ✗ |
| AI summary / AI priority suggestion | ✓ | ✓ | ✓ |

## 5.3 Policies

| Policy | `before()` | Rules |
|---|---|---|
| `CustomerPolicy` | admin → allow all | view/create/update: everyone approved; delete: no one else |
| `InteractionPolicy` | admin → allow all | update, delete, completeFollowUp: author only (`user_id === auth id`), which prevents IDOR |
| `TicketPolicy` | admin → allow all | create: everyone; update: role support; delete: no one else |
| `UserPolicy` | **none, on purpose** | viewAny: admin; update/delete: admin and not themselves, so the last admin can't lock everyone out |

## 5.4 Gates

| Gate | Rule | Used by |
|---|---|---|
| `view-sensitive-data` | admin | `<x-id-number>`, ID-number search, changing a saved ID number |
| `export-customers` | admin | `ReportRequest` for `/reports/customers*` |
| `export-tickets` | admin or support | `ReportRequest` for `/reports/tickets*` |
| `view-reports` | any of the two above | Sidebar "Reports" link |

Rate limiter `ai` (same file): 10 requests per minute, keyed by user id.

## 5.5 Sensitive data: ID numbers

MyKad numbers contain a date of birth, so they get the strictest handling in the app.

- **Display.** Admins see the full number. Everyone else sees `••••••-••-5678` (at least half hidden,
  never more than the last four shown), from `Customer::maskedIdNumber()` through `<x-id-number>`.
- **Serialisation.** `#[Hidden(['id_number'])]` keeps it out of `toArray()` and JSON by default.
- **Changes.** For non-admins, a saved ID number is `exclude`d from validated data, so even a crafted
  request cannot change it. They may fill in an empty one.
- **Search.** Only admins search by ID number, and only by the full number (with or without dashes).
  For others a match would confirm a guessed number.
- **Guessing through the form.** The uniqueness check reveals whether a number exists. Non-admins get
  30 ID-number checks per hour (`RateLimiter::hit`, atomic), after which every ID number is refused.
  Refusals and "already taken" answers are logged with the user id, never the number.
- **Exports.** Customer reports (all ID numbers, phones, addresses) are admin-only.
- **AI.** ID number, phone, email and address are never put into prompts.

## 5.6 Mass assignment

Only the fields in each model's `#[Fillable]` can be set from request data. Ownership and privilege
columns are set explicitly by the code that has checked permission:

| Column | Set by |
|---|---|
| `users.role`, `users.approved_at` | `Admin\UserController@update` with `forceFill`, after `UserPolicy@update` |
| `customers.created_by`, `tickets.created_by` | Controllers, from the signed-in user |
| `interactions.customer_id` | The relationship (`$customer->interactions()->make()`) from the URL |
| `interactions.user_id` | Controller, from the signed-in user |
