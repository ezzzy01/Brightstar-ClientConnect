# 7. Deployment and operations

## 7.1 Environments

| Environment | How it runs | Assets | Debug | Mail |
|---|---|---|---|---|
| Development | `docker compose up -d` | Vite dev server (hot reload) | on | Mailpit |
| Test / CI | `php artisan test` (GitHub Actions) | `npm run build` | n/a | `array` driver |
| Public demo | `compose.yaml` + `compose.public.yaml` behind an HTTPS proxy | built files | off | Mailpit at `/mailpit/` |
| Production | Not set up; see the checklist in 7.4 | built files | off | a real mail service |

## 7.2 Public demo mode

Shares one running copy over HTTPS, for example with Tailscale Funnel. One address serves the CRM
at `/` and the Mailpit inbox at `/mailpit/` (behind its own sign-in).

```bash
echo "PUBLIC_HOST=myhost.tailnet.ts.net:10000" >> .env          # the address visitors will use
docker compose stop node && rm -f public/hot                    # no Vite dev server
docker compose run --rm --no-deps node npm run build            # built CSS/JS
docker compose -f compose.yaml -f compose.public.yaml up -d
tailscale funnel --bg --https=10000 http://127.0.0.1:8088
```

What `compose.public.yaml` changes:

| Change | Reason |
|---|---|
| `APP_DEBUG=false` for `app` (container environment wins over `.env`) | Error pages never show code or settings |
| `APP_URL=https://PUBLIC_HOST` for `app` | The header link in emails points to the public address, not localhost |
| `node` moved to the `dev` profile | The Vite dev server is only reachable from the host machine |
| `restart: unless-stopped` on app, mysql, mailpit, mailpit-gate | Back after a reboot |
| `mailpit-gate` publishes `127.0.0.1:8088` | The single public entry point |
| `PUBLIC_HOST` passed to Caddy | Upstream `Host` is fixed, so a forged Host header can't poison links in emails |

The app's start script runs `php artisan serve --no-reload`. Without `--no-reload`, `artisan serve` starts
PHP with only a short list of environment variables, so `APP_DEBUG=false` above would be ignored and
`PHP_CLI_SERVER_WORKERS` (4) would be too, leaving one worker. The cost: after editing `.env`, restart the
app (`docker compose restart app`).

The gate also keeps the shared link fast over a relayed connection: responses are compressed (`zstd`,
`gzip`; the main stylesheet goes from about 52 KB to 10 KB) and Vite's built files under `/build/`, whose
names change with every build, are sent with `Cache-Control: public, max-age=31536000, immutable`, so a
browser downloads them once.

Proxy chain: visitor → HTTPS proxy → Caddy `:8088` → `app:8000` (or Mailpit for `/mailpit/*`).
Caddy sets `X-Forwarded-Proto: https`; Laravel trusts `X-Forwarded-For` and `X-Forwarded-Proto` only
from the Docker network (`bootstrap/app.php`), so links are `https` and rate limits see each
visitor's real address. Email bodies and Mailpit API responses carry `Content-Security-Policy: sandbox`.

**Stop sharing:** `tailscale funnel --https=10000 off`. **Back to development:** `docker compose up -d`.

**Caution:** the demo accounts' password is `password`. Share the address only with people you would
give those accounts to, and reset the data afterwards (`php artisan migrate:fresh --seed`).

**Nightly reset (optional, host side):** a public demo can be changed by anyone with a demo account, so
the demo host runs a scheduled job every night at 03:00 that reseeds the database and empties Mailpit:

```bash
docker compose exec -T app php artisan migrate:fresh --seed --force
docker compose exec -T app curl -fsS -X DELETE http://mailpit:8025/mailpit/api/v1/messages
```

On Linux this is a systemd user timer (`OnCalendar=*-*-* 03:00`, `Persistent=true`, so a missed run
happens at the next start). The seeder uses random values, so ticket numbers and counts change each night;
the five demo accounts stay the same.

## 7.3 Operations

| Task | Command / place |
|---|---|
| Health check | `GET /up` returns 200 when the app boots |
| Application log | `storage/logs/laravel.log` (warnings for refused ID numbers, AI failures) |
| Request log | `docker compose logs -f app` |
| Back up the database | `docker compose exec mysql sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" clientconnect' > backup.sql` |
| Restore | `docker compose exec -T mysql sh -c 'mysql -u root -p"$MYSQL_ROOT_PASSWORD" clientconnect' < backup.sql` |
| Reset demo data | `docker compose exec app php artisan migrate:fresh --seed` |
| Apply new migrations | Automatic on container start; or `php artisan migrate --force` |
| Clear caches after config changes | `php artisan optimize:clear` |
| Forget cached AI summaries | `php artisan cache:clear` |

## 7.4 Production checklist

The app is built to be production-ready in structure; these steps are still needed for real use:

| Area | Step |
|---|---|
| Web server | Replace `php artisan serve` with PHP-FPM behind Nginx or Caddy; run `php artisan optimize` |
| HTTPS | Terminate TLS at the proxy; add `Strict-Transport-Security`; set `SESSION_SECURE_COOKIE=true` |
| Content Security Policy | Add a CSP; views already have no inline handlers, only the theme script in `<head>` needs a nonce |
| Environment | `APP_ENV=production`, `APP_DEBUG=false`, unique `APP_KEY`, strong database passwords |
| Mail | A real SMTP / API mail service; move notifications to a queue with a worker (`queue:work`) |
| Data | Scheduled MySQL backups and a tested restore; retention policy for customer data (PDPA) |
| Accounts | Remove the seeded demo accounts; first admin created by a command or seeder with a strong password |
| Monitoring | Log shipping and alerts on 5xx and failed logins; uptime check on `/up` |
| Scale | If tables grow large: cache dashboard counts, move chart grouping into SQL, queue large exports |
| AI | Review the feature with the business before enabling it on real customer data |
