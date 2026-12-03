# ClientConnect CRM

A customer relationship manager built with **Laravel 13**, **MySQL 8.4** and **Tailwind CSS**:
customers, interaction tracking, helpdesk tickets, reports and a dashboard.

> Work in progress. Full documentation comes in the final stage.

## Run it with Docker

You only need Docker. PHP, Composer, MySQL and Node all run inside containers.

```bash
cp .env.example .env                          # then change the passwords
docker compose up -d --build                  # start app, MySQL and Vite
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed  # tables + demo accounts
```

Open http://localhost:8000

| Container | What it does | Port |
|---|---|---|
| `app` | PHP 8.4 running Laravel (`php artisan serve`) | 8000 |
| `mysql` | MySQL 8.4 database (data kept in a Docker volume) | 3307 |
| `node` | Vite dev server: builds Tailwind CSS and reloads the page on changes | 5173 |
| `mailpit` | Catches outgoing email (password reset) so you can read it | 8025 |

## Demo accounts

All use the password `password`. Reset everything with `docker compose exec app php artisan migrate:fresh --seed`.

| Email | Role | Can do |
|---|---|---|
| admin@clientconnect.test | Admin | Everything, including staff accounts |
| support@clientconnect.test | Support | Helpdesk tickets |
| support2@clientconnect.test | Support | Helpdesk tickets |
| user@clientconnect.test | Staff | Customers and interactions |
| new@clientconnect.test | (waiting) | Nothing yet: shows the approval flow |

## Who can do what

New sign-ups first **verify their email** (link sent by email), then see a **"waiting for approval"** page
until an admin approves them under **Users** (the admin picks their role, and they get an email).
An unverified address can't be approved. Staff can report tickets, but new tickets always start **Open** and unassigned. Rules live in `app/Policies`; anything not allowed returns **403 Forbidden**.

| Action | Admin | Support | Staff |
|---|---|---|---|
| View customers, interactions, tickets | ✓ | ✓ | ✓ |
| Add / edit customers, log interactions, open tickets | ✓ | ✓ | ✓ |
| Edit, delete or mark a follow-up done on an interaction | ✓ | own only | own only |
| Change ticket status, priority, assignee | ✓ | ✓ | ✗ |
| Be assigned a ticket | ✓ | ✓ | ✗ |
| Delete customers or tickets | ✓ | ✗ | ✗ |
| Ticket reports (CSV / PDF) | ✓ | ✓ | ✗ |
| Customer reports (CSV / PDF, includes ID numbers) | ✓ | ✗ | ✗ |
| Approve users, change roles, revoke access | ✓ (not their own account) | ✗ | ✗ |
 Forgot-password and approval emails land in Mailpit at http://localhost:8025.

## Dashboard

Four headline numbers (customers, active tickets, follow-ups due, interactions this week), two
Chart.js charts (interactions per week by type, active tickets by priority; each with a table view),
and three lists that follow your role: your own follow-ups due, your ticket queue if you're on the
support team, and the latest interactions. The charts load after the page with `fetch()` from
`/dashboard/charts` (JSON).

## Reports

**Reports** in the top bar: pick Tickets or Customers, filter (date range, status, priority, assignee,
search, customers with active tickets / never contacted), check the summary and preview, then
**Download CSV** (all rows, UTF-8 for Excel) or **Download PDF** (A4 landscape, first 500 rows).
Built with [Laravel Excel](https://laravel-excel.com) and [dompdf](https://github.com/barryvdh/laravel-dompdf).
CSV cells that start with `=`, `+`, `-` or `@` get a leading `'` so Excel never runs them as formulas.

Stop everything with `docker compose down` (add `-v` to also delete the database).
