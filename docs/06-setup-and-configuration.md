# 6. Setup and configuration

## 6.1 Prerequisites

| Need | Version | Notes |
|---|---|---|
| Docker Engine + Docker Compose | Compose v2 | The only requirement for the Docker setup |
| Git | any | |
| Free ports on 127.0.0.1 | 8000, 3307, 5173, 8025 (8088 in public mode) | Change in `compose.yaml` if taken |
| Optional: Ollama | recent | Only for the AI helpers |

## 6.2 Install with Docker (recommended)

```bash
git clone https://github.com/ezzzy01/Brightstar-ClientConnect.git clientconnect-crm
cd clientconnect-crm
cp .env.example .env              # set DB_PASSWORD, DB_ROOT_PASSWORD, MAILPIT_PASSWORD
docker compose up -d --build
docker compose logs -f app        # wait for "Server running"
```

On first start `docker/app/start.sh`:

1. runs `composer install` if `vendor/` is missing,
2. generates `APP_KEY` if `.env` has none,
3. runs `php artisan migrate --force` (only new migrations),
4. seeds demo data if the `users` table is empty,
5. starts `php artisan serve` on port 8000 with 4 workers.

The `node` container runs `npm install && npm run dev` (Vite with hot reload).

Open http://localhost:8000 and sign in with a demo account ([Data model 3.6](03-data-model.md)).
Emails (verification, password reset, approval) arrive in Mailpit at http://localhost:8025/mailpit/
(login `MAILPIT_USER` / `MAILPIT_PASSWORD`).

## 6.3 Install without Docker

Requires PHP 8.4 with `pdo_mysql`, `zip`, `gd`, `mbstring`; Composer 2; Node 22; MySQL 8.

```bash
composer install
npm install && npm run build
cp .env.example .env              # DB_HOST=127.0.0.1, DB_PORT=3306, MAIL_HOST to your SMTP test server
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

## 6.4 Environment variables

Set in `.env` (copied from `.env.example`). `.env` is never committed. After changing `.env`, restart the app
(`docker compose restart app`): the server runs with `--no-reload` so that Docker settings such as
`APP_DEBUG=false` in public mode reach it.

| Variable | Default (`.env.example`) | Purpose |
|---|---|---|
| `APP_NAME` | `ClientConnect CRM` | Page titles, email sender name |
| `APP_ENV` | `local` | `local`, `production`; tests force `testing` |
| `APP_KEY` | empty | Encryption key; generated on first start |
| `APP_DEBUG` | `true` | Detailed error pages; **must be false when shared** (public mode sets it) |
| `APP_TIMEZONE` | `Asia/Kuala_Lumpur` | Dates shown and stored |
| `APP_URL` | `http://localhost:8000` | Base URL for console-generated links and the header link in emails. Public mode sets it to `https://PUBLIC_HOST` |
| `APP_FAKER_LOCALE` | `ms_MY` | Malaysian names and numbers in seed data |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT` | `mysql`, `mysql`, `3306` | Inside Docker the host is the `mysql` service |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `clientconnect`, `clientconnect`, `secret` | Also used by the MySQL container on first start |
| `DB_ROOT_PASSWORD` | `rootsecret` | MySQL root, used by the health check |
| `SESSION_DRIVER`, `SESSION_LIFETIME` | `database`, `120` | Sessions in MySQL, 2 hours idle |
| `CACHE_STORE` | `database` | AI summaries, rate-limit counters |
| `QUEUE_CONNECTION` | `database` | Not used yet; mail is sent during the request |
| `BCRYPT_ROUNDS` | `12` | Password hashing cost |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT` | `smtp`, `mailpit`, `1025` | All mail goes to Mailpit in development |
| `MAIL_FROM_ADDRESS` | `no-reply@clientconnect.test` | |
| `MAILPIT_USER`, `MAILPIT_PASSWORD` | `admin`, `change-me` | Sign-in for the Mailpit page; the gate refuses to start without a password |
| `PUBLIC_HOST` | (unset) | Public mode only: the address visitors use, e.g. `myhost.tailnet.ts.net:10000` |
| `AI_ENABLED` | `false` | Switch the AI helpers on |
| `OLLAMA_URL` | `http://host.docker.internal:11434` | Where the app reaches Ollama (or the bridge) |
| `OLLAMA_MODEL` | `qwen3:8b` | Any Ollama model with JSON output |
| `OLLAMA_TIMEOUT` | `90` | Seconds |
| `COMPOSE_PROFILES` | (commented) | `ollama-bridge` on Linux, see 6.5 |
| `OLLAMA_BRIDGE_KEY` | empty | Shared secret between the app and the bridge |

## 6.5 Optional: local AI

1. Install Ollama and run `ollama pull qwen3:8b` (about 5 GB).
2. Set `AI_ENABLED=true` in `.env`.
3. **Docker Desktop (Windows, macOS):** nothing else; `host.docker.internal` reaches Ollama.
4. **Linux:** Ollama listens on 127.0.0.1, which containers cannot reach. Set
   `COMPOSE_PROFILES=ollama-bridge` and a random `OLLAMA_BRIDGE_KEY`
   (`php -r "echo bin2hex(random_bytes(24));"`), then `docker compose up -d`. The bridge listens on
   Docker's bridge address `172.17.0.1:11434`, which is where `host.docker.internal` points from the
   app container, so `OLLAMA_URL` stays the default. It accepts only `POST /api/chat` with the key;
   everything else gets 403.

Without Ollama the app works fully; the AI buttons say the feature is off.

## 6.6 Daily commands

```bash
docker compose up -d                                       # start
docker compose down                                        # stop, data kept
docker compose down -v                                     # stop and delete the database volume
docker compose exec app php artisan migrate:fresh --seed   # fresh demo data
docker compose exec app php artisan test                   # tests
docker compose exec app vendor/bin/pint                    # fix code style
docker compose exec app php artisan tinker                 # REPL
docker compose logs -f app                                 # request log
```

## 6.7 Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| Page without styles, console errors for `localhost:5173` | `public/hot` exists but Vite isn't running | `docker compose up -d node`, or `rm public/hot && npm run build` |
| Styles look old after changing `tailwind.config.js` | Vite caches the config | `docker compose restart node` |
| `SQLSTATE[HY000] [2002]` on first start | MySQL still starting | Wait for the health check; `docker compose logs mysql` |
| 419 "Page expired" | Session expired or CSRF token stale | Reload the page and submit again |
| Redirected to "Waiting for approval" | Account not approved | Sign in as admin → Users → Approve |
| `mailpit-gate` exits at start | `MAILPIT_PASSWORD` empty | Set it in `.env` |
| AI says "not reachable" | Ollama off, wrong `OLLAMA_URL`, or bridge key mismatch | `curl` Ollama from the host; check `.env`; `docker compose logs ollama-bridge` |
| Port already in use | Another service on 8000/3307/5173/8025 | Change the host side of the port in `compose.yaml` |
