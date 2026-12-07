#!/bin/sh
# Start-up for the app container. Safe to run every time; on a fresh clone it does the setup:
#   1. install PHP packages (vendor/) if missing
#   2. create APP_KEY if .env doesn't have one
#   3. run database migrations (only new ones run)
#   4. add demo data if the database has no users yet
#   5. start the web server
set -e

[ -f vendor/autoload.php ] || composer install --no-interaction --prefer-dist

grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force

php artisan migrate --force

if [ "$(php artisan tinker --execute 'echo App\Models\User::count();' 2>/dev/null | tail -n 1)" = "0" ]; then
    echo "Empty database: adding demo data"
    php artisan db:seed --force
fi

# --no-reload: without it, "artisan serve" drops the container's environment (so APP_DEBUG=false
# and APP_URL from compose.public.yaml would be ignored) and runs one worker only, ignoring
# PHP_CLI_SERVER_WORKERS. The cost: after editing .env, restart the app (docker compose restart app).
exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
