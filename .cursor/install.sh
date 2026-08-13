#!/usr/bin/env bash
# Idempotent install script for the ComPro (MoneyHub) Laravel Cloud Agent environment.
# Runs after the repository is checked out. Safe to run multiple times.
set -euo pipefail

cd "$(dirname "$0")/.."

echo "==> Installing PHP dependencies (composer)"
composer install --no-interaction --prefer-dist

echo "==> Installing JavaScript dependencies (npm)"
if [ -f package-lock.json ]; then
  npm ci
else
  npm install
fi

# Create a local .env if one does not already exist. The application defaults to
# MySQL, but a migration index name exceeds MySQL's 64-character identifier limit,
# so this environment uses SQLite (the same driver the repo's phpunit.xml uses).
if [ ! -f .env ]; then
  echo "==> Creating .env (SQLite)"
  cp .env.example .env
  sed -i \
    -e 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' \
    -e '/^DB_HOST=/d' \
    -e '/^DB_PORT=/d' \
    -e '/^DB_DATABASE=/d' \
    -e '/^DB_USERNAME=/d' \
    -e '/^DB_PASSWORD=/d' \
    .env
fi

# Generate an application key only when it is missing.
if ! grep -qE '^APP_KEY=base64:' .env; then
  echo "==> Generating application key"
  php artisan key:generate --force
fi

echo "==> Ensuring SQLite database file exists"
touch database/database.sqlite

echo "==> Running migrations"
php artisan migrate --force

# Seed demo data only when the database is empty, to keep this script idempotent.
USER_COUNT="$(php artisan tinker --execute='echo App\Models\User::count();' 2>/dev/null | tail -n1 | tr -dc '0-9')"
if [ "${USER_COUNT:-0}" = "0" ]; then
  echo "==> Seeding demo users and posts"
  php artisan db:seed --class=UserSeeder --force
  php artisan db:seed --class=PostSeeder --force
else
  echo "==> Database already seeded (${USER_COUNT} users); skipping seed"
fi

# Remove any stale Vite hot file so built assets are used when the Vite dev
# server is not running. The dev server recreates this file when started.
rm -f public/hot

echo "==> Building front-end assets"
npm run build

echo "==> Install complete"
