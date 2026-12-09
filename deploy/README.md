# Production Droplet hardening

Reference material for the self-managed DigitalOcean Droplet running
production. Nothing in this directory is applied automatically — review
and adapt each piece, then apply it on the server yourself.

## Files here

- `nginx/production-current.conf` — the config actually live on the
  Droplet (`/etc/nginx/sites-enabled/laravel`): https://radagile.com is
  canonical; http, www. and the old radigile.com domain 301-redirect to it.
  Keep it in sync when the server config changes.

- `nginx/radagile.conf` — original hardened reference server block. Its useful parts (HTTP/2, `server_tokens off`, gzip for assets, static-file caching, `try_files $uri =404` for PHP) are now in `production-current.conf`; security headers come from the app's SecurityHeaders middleware instead of nginx, to avoid duplicates: forces HTTPS, serves only
  `public/`, blocks `.env`/`.git`/`storage`/`bootstrap/cache` from ever
  being served directly, adds security headers as a backup for anything
  that doesn't reach PHP, caches static assets.
  Apply: adapt the domain/socket path, drop into
  `/etc/nginx/sites-available/`, symlink into `sites-enabled/`,
  `nginx -t && systemctl reload nginx`.

- `php/hardening.ini` — **applied** (2026-12-09) as `/etc/php/8.5/fpm/conf.d/99-radagile-hardening.ini`. PHP-FPM overrides: turns off `expose_php` and
  `display_errors`, disables a set of functions the app doesn't need
  (`exec`, `shell_exec`, `system`, etc.), sets upload limits and
  session-cookie flags.
  Apply: adjust the PHP version path, drop into
  `/etc/php/8.5/fpm/conf.d/99-radagile-hardening.ini`,
  `systemctl restart php8.5-fpm`.

- `deploy.sh` — the deploy script for the production Droplet (Ubuntu,
  PHP 8.5, app in `/var/www/laravel`, PHP-FPM as `www-data`, files owned
  by `larasail:www-data`). Run it as root from your Mac:
  `ssh root@137.184.2.45 'bash -s' < deploy/deploy.sh`.
  It refuses to run if tracked files were edited on the server, backs up
  the database and `.env` to `/root/backups/<timestamp>/` (keeps 10), then
  in maintenance mode: pulls `main`, `composer install --no-dev`, rebuilds
  assets only if frontend files changed, migrates, re-caches
  config/routes/views, fixes cache-dir ownership, reloads PHP-FPM and
  brings the site back up. If a step fails it says which one and leaves the
  site in maintenance mode. `composer.json` pins `platform.php` to 8.5 so
  the lock file always installs on the server; change that pin when the
  server's PHP is upgraded.

- `php/performance.ini` — **applied** (2026-12-09) as `/etc/php/8.5/fpm/conf.d/98-radagile-performance.ini`. OPcache tuning (the single biggest PHP-level
  performance lever available — without it, every file is recompiled from
  scratch on every request). Apply the same way as `hardening.ini`, into
  its own conf.d file. Uses `validate_timestamps=0` for speed, which means
  a deploy needs an explicit PHP-FPM reload to take effect — `deploy.sh`
  already does this.

## Not file-based — do these directly on the server

**Session/cache: move off MySQL onto Redis.** `SESSION_DRIVER` and
`CACHE_STORE` are both `database` right now — every request does a DB
round-trip just for session handling, competing with real app queries for
DB connections. Neither is installed locally in this dev environment either
(confirmed: no `redis-server` running, connection refused), so this can only
be verified once it's actually set up somewhere. To move to Redis:

```bash
sudo apt install redis-server
sudo systemctl enable --now redis-server
```

The PHP `redis` extension may already be present (check `php -m | grep redis`);
if not, `sudo apt install php8.5-redis` (matching your PHP version) or
`composer require predis/predis` as a pure-PHP fallback that needs no
extension. Then in `.env`:

```
SESSION_DRIVER=redis
CACHE_STORE=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

No application code changes needed — `config/session.php` and
`config/cache.php` already read these via env vars.

**MySQL: stop using `root` as the app's database user.** The current
`.env` pattern (`DB_USERNAME=root`) means a compromise of the app gets
full instance-wide MySQL privileges — `DROP DATABASE`, `GRANT`, access
to every other schema on the box — not just this app's data. Create a
scoped user instead:

```sql
CREATE USER 'radagile_app'@'localhost' IDENTIFIED BY '<generate a long random password>';
GRANT SELECT, INSERT, UPDATE, DELETE ON radagiledb.* TO 'radagile_app'@'localhost';
FLUSH PRIVILEGES;
```

Then update production's `DB_USERNAME`/`DB_PASSWORD` to match and
restart PHP-FPM. This user deliberately can't `DROP`/`ALTER`/`GRANT` —
run migrations with a separate, more privileged connection (e.g. `root`
used only interactively for `php artisan migrate`, never stored in the
app's own `.env`).

**Firewall:** only 22 (SSH, ideally key-only + non-standard port or
fail2ban), 80, and 443 should be reachable from the public internet.
MySQL (3306) should not be — confirm with `ufw status` /
`doctl compute firewall list` that the DB port isn't open externally.

**`.env` on the box:** confirm `APP_ENV=production` and
`APP_DEBUG=false` are actually set there — those two are what suppress
Laravel's own debug/stack-trace pages. Also confirm `STRIPE_WEBHOOK_SECRET`
is set (the `/stripe/webhook` route now hard-rejects every request,
including legitimate ones, until it is).

**Deploys:** run `php artisan config:cache`, `route:cache`, and
`view:cache` as part of the deploy step (not required, but standard
practice and closes a class of accidental info-disclosure from
uncached config reads under load).

> **Current state (Dec 2026):** production still runs `QUEUE_CONNECTION=sync`
> (jobs run inline, no worker needed). The steps below apply once it is
> switched to `database`.

**Queue worker — required, not optional, as of this change.** `QUEUE_CONNECTION`
is now `database` instead of `sync` (invite/registration emails are queued via
`->queue()`/`ShouldQueue` instead of blocking the request on Mailgun). Queued
jobs just sit in the `jobs` table until something processes them — **with no
worker running, every invite/registration email silently never sends.** Before
deploying this change:

1. Run the new migration if not already applied: `php artisan migrate` (the
   `jobs`/`failed_jobs` tables ship with Laravel's default migrations).
2. Run a persistent worker via supervisor (or systemd) — don't just run
   `php artisan queue:work` in a terminal, it'll die on logout/deploy:

   ```ini
   ; /etc/supervisor/conf.d/radagile-worker.conf
   [program:radagile-worker]
   process_name=%(program_name)s_%(process_num)02d
   command=php /var/www/laravel/artisan queue:work --sleep=3 --tries=3 --max-time=3600
   autostart=true
   autorestart=true
   numprocs=1
   user=www-data
   redirect_stderr=true
   stdout_logfile=/var/www/laravel/storage/logs/worker.log
   ```

   `supervisorctl reread && supervisorctl update && supervisorctl start radagile-worker:*`

3. Every deploy that changes code the worker touches needs
   `supervisorctl restart radagile-worker:*` (or `queue:restart` after the
   next job finishes) — a long-lived worker process caches the old code in
   memory otherwise.
