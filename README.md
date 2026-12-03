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
| user@clientconnect.test | Staff | Customers and interactions |

New sign-ups always start as **Staff**. Forgot-password emails land in Mailpit at http://localhost:8025.

Stop everything with `docker compose down` (add `-v` to also delete the database).
