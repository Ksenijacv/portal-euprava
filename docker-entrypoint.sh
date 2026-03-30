#!/usr/bin/env bash
#
# Portal eUprava container entrypoint.
# Prepares the environment, generates a fresh SQLite database, seeds the demo
# data (including the Ksenija Cvjetan account) and starts the HTTP server.

set -euo pipefail

cd /var/www/html

# Laravel still needs a .env file even when env vars are injected by the host.
if [ ! -f .env ]; then
  cp .env.example .env
fi

# Generate a valid APP_KEY only if the platform did not provide one.
if [ -z "${APP_KEY:-}" ]; then
  php artisan key:generate --force
fi

# Re-run package auto-discovery against the installed vendor tree.
php artisan package:discover --ansi || true

# SQLite database file (ephemeral on the free tier; re-seeded on each boot).
mkdir -p database
touch database/database.sqlite

# Fresh schema + demo data.
php artisan migrate:fresh --force --seed

# Public storage symlink for attachments (ignore if it already exists).
php artisan storage:link || true

# Serve on the port provided by the host (Render injects $PORT).
exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
