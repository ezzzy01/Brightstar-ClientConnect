# 3. Data model

![Tables and relationships](images/database.png)

## 3.1 Tables

Framework tables (`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`,
`password_reset_tokens`) come from Laravel's default migrations and are not described here.

### users

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint unsigned, PK | no | |
| `name` | varchar(255) | no | |
| `email` | varchar(255), unique | no | Sign-in name |
| `role` | varchar(20), index | no | `App\Enums\Role`: `admin`, `support`, `user`; default `user`; **not fillable** |
| `approved_at` | timestamp | yes | NULL = waiting for approval; **not fillable** |
| `email_verified_at` | timestamp | yes | Set by email verification (`MustVerifyEmail`) |
| `password` | varchar(255) | no | bcrypt hash (12 rounds); hidden from serialisation |
| `remember_token` | varchar(100) | yes | "Keep me signed in"; hidden |
| `created_at`, `updated_at` | timestamp | yes | |

### customers

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint unsigned, PK | no | |
| `name` | varchar(150), index | no | Sorted and searched by name |
| `email` | varchar(255), unique | yes | Many NULLs allowed |
| `id_number` | varchar(20), unique | yes | MyKad or passport; `#[Hidden]` on the model; admins see it in full |
| `phone` | varchar(20), index | no | Staff look customers up by phone |
| `address` | text | yes | |
| `notes` | text | yes | |
| `created_by` | FK → `users.id`, **nullOnDelete** | yes | Set by the controller, never from the form |
| `created_at`, `updated_at` | timestamp | yes | |

### interactions

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint unsigned, PK | no | |
| `customer_id` | FK → `customers.id`, **cascadeOnDelete** | no | From the URL, not fillable |
| `user_id` | FK → `users.id`, **nullOnDelete** | yes | Author, from the session, not fillable |
| `type` | varchar(20) | no | `App\Enums\InteractionType`: `call`, `email`, `meeting`, `whatsapp` |
| `occurred_at` | datetime | no | When the contact happened |
| `notes` | text | no | |
| `follow_up_on` | date | yes | Date to contact again |
| `follow_up_done_at` | timestamp | yes | NULL = still pending; cleared when `follow_up_on` changes |
| `created_at`, `updated_at` | timestamp | yes | |

Indexes: `(customer_id, occurred_at)` for the customer timeline; `(follow_up_done_at, follow_up_on)`
for pending and overdue follow-ups.

### tickets

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | bigint unsigned, PK | no | Shown as `#27` |
| `customer_id` | FK → `customers.id`, **cascadeOnDelete** | no | Must exist (`exists:customers,id`) |
| `title` | varchar(200) | no | |
| `description` | text | no | |
| `status` | varchar(20), default `open` | no | `App\Enums\TicketStatus`: `open`, `in_progress`, `resolved`, `closed` |
| `priority` | varchar(10), default `medium` | no | `App\Enums\TicketPriority`: `low`, `medium`, `high` |
| `assigned_to` | FK → `users.id`, **nullOnDelete** | yes | NULL = unassigned; must be an assignable user |
| `created_by` | FK → `users.id`, **nullOnDelete** | yes | Set by the controller |
| `resolved_at` | timestamp | yes | Set by the `saving` model event when status becomes resolved or closed, cleared when reopened |
| `created_at`, `updated_at` | timestamp | yes | `created_at` is the brief's "created date and time" |

Indexes: `(status, priority)` for the list and tabs; `(assigned_to, status)` for "my tickets" and the
sidebar count.

## 3.2 Relationships

| From | Relationship | To | Eloquent |
|---|---|---|---|
| Customer | has many | Interaction (newest first) | `Customer::interactions()` |
| Customer | has many | Ticket (newest first) | `Customer::tickets()` |
| Customer | belongs to | User (creator) | `Customer::creator()` |
| Interaction | belongs to | Customer, User (author) | `customer()`, `user()` |
| Ticket | belongs to | Customer, User (assignee), User (creator) | `customer()`, `assignee()`, `creator()` |
| User | has many | Ticket (assigned) | `User::assignedTickets()` |

## 3.3 Delete behaviour

| When this is deleted | What happens | Why |
|---|---|---|
| A customer | Their interactions and tickets are deleted (database cascade); their cached AI summary is forgotten (`Customer::booted`) | No orphan history; only admins may do it, and the dialog names the counts |
| A user | Their customers, interactions and tickets stay; `created_by`, `user_id`, `assigned_to` become NULL | Business records outlive staff accounts |
| An interaction or ticket | Only that row | |

## 3.4 Enums

| Enum | Values (stored) | Labels / extras |
|---|---|---|
| `Role` | `admin`, `support`, `user` | Admin, Support, Staff |
| `InteractionType` | `call`, `email`, `meeting`, `whatsapp` | Phone call, Email, Meeting, WhatsApp; badge colours |
| `TicketStatus` | `open`, `in_progress`, `resolved`, `closed` | `active()` = open + in progress; `isActive()` |
| `TicketPriority` | `low`, `medium`, `high` | `orderBySql()` = `CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END` |

Enums are stored as strings, cast by Eloquent and validated with `Rule::enum`. See
[decision 11.4](11-design-decisions.md).

## 3.5 Query scopes

| Scope | SQL shape |
|---|---|
| `Customer::search($term, $includeIdNumber)` | `WHERE (name LIKE ? OR email LIKE ? OR phone LIKE ? [OR id_number IN (?, ?)])` |
| `Ticket::active()` | `WHERE status IN ('open', 'in_progress')` |
| `Ticket::filter($filters)` | status / priority / assigned / `q` (title, or customer name via `WHERE EXISTS`) |
| `Interaction::pendingFollowUp()` | `follow_up_on IS NOT NULL AND follow_up_done_at IS NULL` |
| `Interaction::followUpDue()` | pending and `follow_up_on < tomorrow` |
| `Interaction::overdue()` | pending and `follow_up_on < today` |
| `User::pending()` / `approved()` / `assignable()` | `approved_at` NULL / NOT NULL / approved with role admin or support |

Date conditions are written as ranges on the column, never `whereDate()`, so MySQL can use the index.

## 3.6 Seed data

`database/seeders/DatabaseSeeder.php` creates, with `ms_MY` Faker data:

- Accounts (password `password`): `admin@`, `support@`, `support2@`, `user@` (all approved) and
  `new@clientconnect.test` (waiting for approval).
- 60 customers with MyKad-style ID numbers and +60 phone numbers.
- 0–5 interactions per customer (about 150), some with realistic follow-ups (due, overdue, done).
- 40 tickets with mixed statuses, priorities and assignees.

Reset with `docker compose exec app php artisan migrate:fresh --seed`. All data is fictional.
