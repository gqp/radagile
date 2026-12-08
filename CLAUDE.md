# Radagile

Agile maturity assessment platform: teams take assessments, admins manage the question library, templates and subscriptions, and results feed team maturity analytics. Laravel 11, PHP 8.4 (requires ^8.2), MySQL, Blade + Bootstrap 5 / AdminLTE 4 via Vite, spatie/laravel-permission, Laravel Cashier (Stripe). Formerly "Radigile" (the GitHub repo is still `gqp/radigile`).

## Commands

- `php artisan serve --port=8030` — run locally at http://127.0.0.1:8030.
- `php artisan queue:work` — needed locally for queued jobs (demo data, AI question generation); `QUEUE_CONNECTION=database`.
- `npm run dev` / `npm run build` — Vite assets (`resources/sass/app.scss`, `resources/js/app.js`).
- `php artisan migrate:fresh --seed` — rebuild the local DB with seed data (local only).
- `php artisan test` — PHPUnit. Note: `phpunit.xml` does not set a separate test DB, so tests run against the DB in `.env`; never add `RefreshDatabase` without first pointing tests at their own database.
- `vendor/bin/pint` — code style.

## Local environment

- PHP from Herd Lite (`~/.config/herd-lite/bin`), Node in `~/.local/node`. No Homebrew or Docker.
- MySQL 8.4 from DBngin on 127.0.0.1:3306. DB `radagile`, user `radagile` (credentials in `.env`, never committed). Client binary: `/Users/Shared/DBngin/mysql/8.4.7_arm64/bin/mysql`.
- Port 8030; other local projects use 8000, 8001, 8010, 8020, 8131, 8200.
- Seeded logins, all with password `password`: the admin from `UserSeeder` (Admin role), `user1@example.com` … `user20@example.com` (User role).
- Mail goes to the log (`MAIL_MAILER=log`, see `storage/logs/laravel.log`).
- Optional keys in `.env`: `ANTHROPIC_API_KEY` / `ANTHROPIC_MODEL` for AI question/assessment generation; `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` for billing (the `/stripe/webhook` route rejects everything until the secret is set).

## Conventions

- Roles and permissions: `PermissionSeeder` is the source of truth (Admin and User roles, kebab-case permissions such as `access-admin-panel`, `manage-users`, `take-assessments`). It is idempotent and runs first in `DatabaseSeeder`; re-run it (`php artisan db:seed --class=PermissionSeeder`) after adding a permission. Admin routes use `permission:access-admin-panel`.
- Routes: all in `routes/web.php`. Admin routes are under the `admin` prefix with `auth`, `verified`, `CheckActiveStatus` and `ForcePasswordReset` middleware. `User` implements `MustVerifyEmail`, so seeded users need `email_verified_at`.
- Controllers: user-facing ones in `app/Http/Controllers`, admin ones in `app/Http/Controllers/Admin`.
- Services in `app/Services`: `AiQuestionGenerator` (Anthropic API via `config('services.anthropic.*')`), `AssessmentContextBuilder`, `TeamMaturityService`.
- Queued jobs in `app/Jobs`: `GenerateAssessmentQuestionBatch`, `RunDemoDataSeeder` (admin settings page → generate/remove demo data, `DemoDataSeeder`).
- Never call `env()` outside `config/`.

## Production

Self-managed DigitalOcean droplet (Ubuntu, nginx, PHP-FPM, MySQL). Reference configs and the deploy script are in `deploy/` (see `deploy/README.md`); nothing there is applied automatically.

`docs/AI-Chat-History/` holds old PhpStorm AI chat exports with production MySQL details. Do not commit it.
