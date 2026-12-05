# 1. Overview and requirements

## 1.1 Purpose

ClientConnect is a customer relationship manager for a computer retailer. Sales and support staff use
it to keep customer records, log every contact (phone call, email, meeting, WhatsApp), follow up on
time, run a helpdesk ticket queue and produce reports. Managers get a dashboard of the current state.

## 1.2 Scope

**In scope**

- Accounts: sign-up, sign-in, email verification, password reset, profile, admin approval of new accounts
- Customers: create, read, update, delete, search, sort, paginate
- Interactions: log per customer, edit, delete, follow-up dates, a filterable list of all interactions
- Helpdesk tickets: create, read, update, delete, assign, quick status change, filters, status tabs
- Reports: customer and ticket reports with filters, preview, CSV and PDF download
- Dashboard: totals, to-do lists and two charts
- Global search across customers and tickets
- Role-based access control (admin, support, staff) and protection of ID numbers
- Optional local AI helpers: customer summary, ticket priority suggestion

**Out of scope** (possible later work, see [Design decisions](11-design-decisions.md))

- A public JSON API for other systems or a mobile app
- Sending real email (development uses Mailpit), queues, scheduled jobs
- Multi-branch or multi-company data separation
- File attachments on tickets

## 1.3 Users and roles

| Role | Stored as | Typical person | Main jobs |
|---|---|---|---|
| Admin | `admin` | Manager, owner | Everything, plus approving accounts, full ID numbers, deleting, customer reports |
| Support | `support` | Helpdesk technician | Working the ticket queue: status, priority, assignee; ticket reports |
| Staff | `user` | Sales assistant | Customers, interactions, reporting tickets for customers |
| (waiting) | `approved_at` is NULL | New sign-up | Nothing until an admin approves the account |

The full permission matrix is in [Authorization](05-authorization.md).

## 1.4 Requirements traceability

Each requirement of the take-home brief, and where it is implemented and tested.

| # | Requirement | Implementation | Tests |
|---|---|---|---|
| R1 | Laravel 13, MySQL, Bootstrap or Tailwind, Git | Laravel 13.45, MySQL 8.4 (`compose.yaml`), Tailwind 3, public GitHub repository | CI on every push |
| R2 | User registration, login, password reset with Laravel's scaffolding | Laravel Breeze 2.4 (Blade): `app/Http/Controllers/Auth`, plus `MustVerifyEmail` and the `approved` middleware | `tests/Feature/Auth/*`, `RoleTest` |
| R3 | Customer CRUD: name, email, ID number, phone, address, notes; Eloquent | `CustomerController` (resource), `Customer` model, `CustomerRequest` | `CustomerTest`, `SensitiveDataTest` |
| R4 | Interactions with their own model and migration: customer ID, date and time, type, notes | `Interaction` model, `create_interactions_table` migration, `InteractionController`, `InteractionType` enum | `InteractionTest` |
| R5 | Tickets: customer, title, description, status, priority, created date and time; CRUD; assign to team members | `Ticket` model, `TicketController`, `TicketRequest`, `assigned_to` limited to `User::assignable()` | `TicketTest`, `AuthorizationTest` |
| R6 | CSV and PDF reports for customers and tickets, with filters such as date range and status; Laravel Excel and dompdf; easy-to-use interface | `ReportController`, `app/Reports/*`, `app/Exports/ReportExport.php` (maatwebsite/excel 4.0), dompdf 3.1, report page with preview | `ReportTest` |
| R7 | Dashboard: total customers, recent interactions, pending follow-ups, active tickets and their statuses; charts with Chart.js | `DashboardController` (`index` + `charts` JSON), `resources/js/dashboard.js` | `DashboardTest` |
| R8 | Search customers and tickets; filter tickets by status, priority | `Customer::scopeSearch`, `Ticket::scopeFilter`, `SearchController` | `SearchTest`, `TicketTest` |
| R9 | Roles admin, user, support; only admins manage users and see sensitive data; support manages tickets | `Role` enum, `app/Policies/*`, gates in `AppServiceProvider`, `Admin\UserController` | `AuthorizationTest`, `RoleTest`, `SensitiveDataTest` |
| R10 | Setup and usage documentation, including library setup | `README.md`, this `docs/` folder, `AGENTS.md` | n/a |
| E1 | Code quality: clean, maintainable, best practices | Thin controllers, Form Requests, policies, enums, query scopes; Pint style; strict mode in tests | CI: `pint --test` |
| E2 | Functionality: all features work | 144 automated tests, manual check at four screen widths | CI |
| E3 | User experience: user-friendly, intuitive navigation, clear feedback | Sidebar with counts, labelled Back button, plain wording, flash messages, inline validation errors, confirm dialog, phone layout | `LayoutTest`, `BackLinkTest` |
| E4 | Documentation: setup and usage | This folder and the README | n/a |

## 1.5 Additions beyond the brief

| Addition | Why |
|---|---|
| Email verification and admin approval of new accounts | A CRM holds personal data; open sign-up must not grant access |
| ID-number masking and anti-guessing limits | MyKad numbers contain a date of birth |
| Follow-up dates on interactions, "Mark as done" | How a sales team actually works; feeds "pending follow-ups" |
| Local AI summary and priority suggestion | Role is an AI Engineer position; data never leaves the server |
| Docker one-command setup, CI, security headers, error pages | Reproducible, reviewable, safe defaults |
| Dark mode, phone layout, plain-language interface | Staff on the shop floor, many not comfortable with computers |

## 1.6 Glossary

| Term | Meaning |
|---|---|
| Interaction | One recorded contact with a customer: call, email, meeting or WhatsApp message |
| Follow-up | A date on an interaction when someone must contact the customer again; pending until marked done |
| Active ticket | A ticket whose status is Open or In progress |
| IC / MyKad / ID number | Malaysian identity card number (`YYMMDD-PB-###G`); the first six digits are the date of birth |
| Approved | A user account an admin has let in (`users.approved_at` is set) |
| Assignable | A user who can be given tickets: approved admins and support staff |
