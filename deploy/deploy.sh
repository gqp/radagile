#!/usr/bin/env bash
# Deploy origin/main to the production Droplet. Run as root ON THE SERVER.
#
# From your Mac (runs your local copy of this script on the server):
#   ssh root@137.184.2.45 'bash -s' < deploy/deploy.sh
# Or on the server:
#   bash /var/www/laravel/deploy/deploy.sh
#
# Options (environment variables):
#   APP_DIR=/var/www/laravel   app checkout
#   PHP_FPM=php8.5-fpm         PHP-FPM service to reload
#   FORCE=1                    deploy even if there are no new commits
#   SKIP_BACKUP=1              skip the database/.env backup (not recommended)
#
# Server facts this relies on: PHP 8.5, the app runs as www-data (PHP-FPM), files are
# owned by larasail:www-data, git runs as root, QUEUE_CONNECTION=sync, and the
# git remote is the public HTTPS URL (root has no GitHub key).
#
# Everything is inside main() so bash parses the whole script before running
# it: `git pull` may replace this very file mid-deploy.
set -euo pipefail

main() {
    local APP_DIR="${APP_DIR:-/var/www/laravel}"
    local PHP_FPM="${PHP_FPM:-php8.5-fpm}"
    local BRANCH="main"
    local REMOTE_URL="https://github.com/gqp/radagile.git"
    local BACKUP_ROOT="/root/backups"
    local KEEP_BACKUPS=10
    STEP="preflight"

    [[ $EUID -eq 0 ]] || { echo "Run as root."; exit 1; }
    cd "$APP_DIR"

    # --- Preflight (site stays up) -----------------------------------------
    if [[ "$(git remote get-url origin)" != "$REMOTE_URL" ]]; then
        echo "Setting git remote to $REMOTE_URL"
        git remote set-url origin "$REMOTE_URL"
    fi

    # Hand edits on the server get silently kept or clobbered by a pull, and
    # have caused trouble before (a migration deleted on the server). Stop.
    if ! git diff --quiet HEAD --; then
        echo "Tracked files are modified on the server — resolve before deploying:"
        git status --short --untracked-files=no
        exit 1
    fi

    git fetch --quiet origin "$BRANCH"
    local incoming
    incoming="$(git log --oneline "HEAD..origin/$BRANCH")"
    if [[ -z "$incoming" && "${FORCE:-0}" != "1" ]]; then
        echo "Already up to date at $(git log --oneline -1). Nothing to deploy (FORCE=1 to redeploy)."
        exit 0
    fi
    echo "== Deploying:"; echo "${incoming:-(no new commits, FORCE=1)}"

    # Rebuild frontend assets only when something that feeds them changed.
    local rebuild_assets=0
    if [[ ! -f public/build/manifest.json ]] || git diff --name-only "HEAD..origin/$BRANCH" \
        | grep -qE '^(package(-lock)?\.json|vite\.config\.js|resources/(js|sass|css)/)'; then
        rebuild_assets=1
    fi

    if [[ "${SKIP_BACKUP:-0}" != "1" ]]; then
        STEP="backup"; backup "$BACKUP_ROOT" "$KEEP_BACKUPS"
    fi

    # --- Deploy (site in maintenance mode) ---------------------------------
    trap 'echo; echo "!!! Deploy FAILED at step: $STEP. The site is still in maintenance mode."; echo "    Fix and re-run, or bring it back with: cd $APP_DIR && php artisan up"' ERR
    export COMPOSER_ALLOW_SUPERUSER=1

    STEP="down";      php artisan down --retry=5
    STEP="pull";      git pull --ff-only --quiet origin "$BRANCH"
    STEP="composer";  composer install --no-dev --optimize-autoloader --no-interaction --no-progress
    if [[ $rebuild_assets -eq 1 ]]; then
        STEP="npm ci";    npm ci --no-audit --no-fund
        STEP="npm build"; npm run build
    else
        echo "== Frontend unchanged, keeping existing public/build"
    fi
    STEP="migrate";   php artisan migrate --force
    STEP="caches"
    php artisan config:clear
    php artisan route:clear
    php artisan view:clear
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    # Artisan ran as root above; give the app (www-data) its cache dirs back.
    STEP="permissions"
    chown -R larasail:www-data bootstrap/cache storage
    chmod -R ug+rwX bootstrap/cache storage
    STEP="queue:restart"; php artisan queue:restart
    # Needed if opcache.validate_timestamps=0 (deploy/php/performance.ini).
    STEP="reload php-fpm"; systemctl reload "$PHP_FPM"
    # Background worker (deploy/systemd/radagile-queue.service), if installed:
    # restart so it runs the new code.
    if systemctl list-unit-files radagile-queue.service >/dev/null 2>&1 && systemctl is-enabled --quiet radagile-queue; then
        STEP="restart queue worker"; systemctl restart radagile-queue
    fi
    STEP="up";        php artisan up
    trap - ERR

    echo "== Deployed $(git log --oneline -1)"
    php artisan about --only=environment | grep -E 'Environment |Debug Mode|Maintenance'
}

backup() {
    local root="$1" keep="$2"
    local dir="$root/$(date -u +%Y%m%d-%H%M%S)"
    mkdir -p "$dir"; chmod 700 "$root" "$dir"
    cp -p .env "$dir/env.backup"

    # Use the app's own DB credentials via --defaults-file (not
    # --defaults-extra-file: root's ~/.my.cnf would override the user).
    local cnf; cnf="$(mktemp)"; chmod 600 "$cnf"
    printf '[client]\nuser=%s\npassword="%s"\nhost=%s\nport=%s\n' \
        "$(env_value DB_USERNAME)" "$(env_value DB_PASSWORD)" "$(env_value DB_HOST)" "$(env_value DB_PORT)" > "$cnf"
    mysqldump --defaults-file="$cnf" --single-transaction --no-tablespaces --routines \
        "$(env_value DB_DATABASE)" | gzip > "$dir/db.sql.gz"
    rm -f "$cnf"
    zcat "$dir/db.sql.gz" | tail -1 | grep -q "Dump completed" \
        || { echo "Database backup looks incomplete: $dir/db.sql.gz"; exit 1; }
    echo "== Backup: $dir"

    # Keep only the newest $keep backups.
    ls -1dt "$root"/*/ | tail -n +"$((keep + 1))" | xargs -r rm -rf
}

env_value() {
    grep -E "^$1=" .env | head -1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/'
}

main "$@"
