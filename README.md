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
docker compose exec app php artisan migrate
```

Open http://localhost:8000

| Container | What it does | Port |
|---|---|---|
| `app` | PHP 8.4 running Laravel (`php artisan serve`) | 8000 |
| `mysql` | MySQL 8.4 database (data kept in a Docker volume) | 3307 |
| `node` | Vite dev server: builds Tailwind CSS and reloads the page on changes | 5173 |

Stop everything with `docker compose down` (add `-v` to also delete the database).
