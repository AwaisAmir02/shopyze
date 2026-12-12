#!/usr/bin/env bash
# Deploy on the server, from the app folder, after the new code is in place
# (git pull or upload):   bash deploy.sh
# Stops at the first failure. Building the front-end assets is part of the
# deploy: public/build is gitignored, so without it pages that use a newer
# asset fail with "Unable to locate file in Vite manifest".
set -euo pipefail
cd "$(dirname "$0")"

composer install --no-dev --optimize-autoloader --no-interaction

if command -v npm >/dev/null 2>&1; then
    npm ci
    npm run build
else
    echo "npm is not available on this server. Build locally (npm ci && npm run build)" >&2
    echo "and upload the whole public/build/ folder, then run this script again." >&2
fi
php artisan assets:verify   # fails the deploy if public/build is missing or stale

php artisan migrate --force
php artisan optimize:clear
php artisan optimize
echo "Deploy finished."
