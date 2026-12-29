#!/usr/bin/env bash
# Deploy on the server, from the app folder:   bash deploy.sh
#
# Visitors see "Service Unavailable" (503) from before the new code arrives
# until its migrations have run: new code on the old database answers every
# store page with an error 500. BACK UP THE DATABASE FIRST (DEPLOYMENT.md, 3).
#
# With git, this script fetches the new code itself. If you upload the code
# instead, put the site in maintenance mode BEFORE uploading, with the same
# command as in go_down below.
#
# It stops at the first failure. After the new code is in place the site then
# stays in maintenance mode, until a later run succeeds. Building the
# front-end assets is part of the deploy: public/build is gitignored, so
# without it pages that use a newer asset fail with "Unable to locate file in
# Vite manifest".
set -Eeuo pipefail
cd "$(dirname "$0")"

# The page is made now, so it needs nothing from the app while that is being replaced.
go_down() {
    if [ -f vendor/autoload.php ]; then # not on the very first deploy
        php artisan down --render=errors::503 --retry=60
    fi
}

stopped() {
    echo "" >&2
    echo "DEPLOY FAILED. The site is still in maintenance mode, because the new code may not" >&2
    echo "work yet. Fix the problem above and run this script again: it brings the site back." >&2
}

# All of it in a function: bash has read it to the end before the new code replaces this file.
deploy() {
    if [ -d .git ]; then
        git fetch # the slow part, while the site is still up
        go_down
        if ! git merge --ff-only '@{upstream}'; then
            php artisan up
            echo "The new code could not be put in place. Nothing was changed and the site is up." >&2
            exit 1
        fi
    else
        go_down
    fi
    trap stopped ERR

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
    php artisan up
    echo "Deploy finished."
    exit
}

deploy
