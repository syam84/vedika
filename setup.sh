#!/usr/bin/env bash
# One-time setup: installs a fresh Laravel 12 skeleton around this folder's code,
# creates a SQLite database with demo data and starts the server.
#   Requirements: PHP 8.2+ (8.3 recommended) with sqlite, Composer.
set -euo pipefail
cd "$(dirname "$0")"

if [ ! -f artisan ]; then
  echo "→ Downloading Laravel skeleton…"
  TMP="$(mktemp -d)"
  composer create-project laravel/laravel "$TMP/skeleton" "^12.0" --no-interaction --prefer-dist
  # Copy skeleton files WITHOUT overwriting this project's own files.
  rsync -a --ignore-existing "$TMP/skeleton/" ./
  rm -rf "$TMP"
fi

[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=base64' .env || php artisan key:generate --force

set_env () { if grep -q "^$1=" .env; then sed -i.bak "s#^$1=.*#$1=$2#" .env; else echo "$1=$2" >> .env; fi; }
set_env APP_NAME "Vedika"
set_env APP_TIMEZONE "Asia/Kolkata"
set_env DB_CONNECTION sqlite
set_env MAIL_MAILER log
rm -f .env.bak

mkdir -p database && touch database/database.sqlite

echo "→ Migrating and seeding demo data…"
php artisan migrate:fresh --seed --force
php artisan storage:link >/dev/null 2>&1 || true

echo ""
echo "✔ Ready. Starting http://127.0.0.1:8000"
echo "  Admin login: admin@malabar.test / password   (more demo accounts on the login page)"
php artisan serve
