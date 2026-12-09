# Radagile

Agile maturity assessment platform: teams take assessments, admins manage the question library, templates and subscriptions, and results feed team maturity analytics. Laravel 13, PHP 8.5 (locally and in production; requires ^8.3), MySQL, Blade + Bootstrap 5.3 (brand theme, light/dark) via Vite, spatie/laravel-permission, Laravel Cashier (Stripe).

## Name

The product is **Radagile** (radagile.com). It was renamed from **Radigile** (radigile.com); always use the new spelling in code, copy, DB names and config. The code/copy rebrand is done. Production now serves https://radagile.com; every radigile.com URL 301-redirects to it. Brand assets (from the radagile brand kit, Dec 2026): logos in `public/imgs/brand/` (use the SVGs; `*-color` on light backgrounds, `*-color-reversed` on the dark sidebar, the `@2x` PNG in emails since mail clients don't render SVG), site icons, `site.webmanifest` and `og-image.png` in `public/`, wired into every layout via `layouts.partials.favicons`. Brand purple `#5B2A86`, lavender `#C9A8EA`, ink `#141414`, wordmark font Outfit. `public/imgs/logo-purple.png` is kept only so emails already sent still show a logo. Still pending: moving email from `email@radigile.com` (Mailgun domain `radigile.com`) to radagile.com. The GitHub repo is `gqp/radagile` (renamed from `gqp/radigile`, which redirects).

## Commands

- `php artisan serve --port=8030` — run locally at http://127.0.0.1:8030.
- `php artisan queue:work` — needed locally for queued jobs (demo data, AI question generation); `QUEUE_CONNECTION=database`.
- `npm run dev` / `npm run build` — Vite assets (`resources/sass/app.scss`, `resources/js/app.js`).
- `php artisan migrate:fresh --seed` — rebuild the local DB with just the admin and reference data (local only). Add sample data with `php artisan db:seed --class=DemoDataSeeder` or the admin settings button.
- `php artisan test` — PHPUnit against the separate `radagile_testing` MySQL DB (set in `phpunit.xml`; same user/password as `.env`). Feature tests use `RefreshDatabase`. `Tests\TestCase` refuses to run unless the DB name ends in `_testing` — if it trips, run `php artisan config:clear` (cached config bypasses `phpunit.xml`).
- `vendor/bin/pint` — code style.
- CI: `.github/workflows/tests.yml` runs `php artisan test` on every pull request and push to `main` (PHP 8.5, MySQL 8.4 `radagile_testing`, assets built first because pages use `@vite`). Keep it green before merging.

## Local environment

- PHP 8.5 and Composer from Laravel Herd (`~/Library/Application Support/Herd/bin`; Herd also provides Node via its nvm). Herd Lite and `~/.local/node` are older leftovers. No Homebrew or Docker.
- MySQL 8.4 from DBngin on 127.0.0.1:3306. DBs `radagile` (dev) and `radagile_testing` (tests), user `radagile` (credentials in `.env`, never committed). Client binary: `/Users/Shared/DBngin/mysql/8.4.7_arm64/bin/mysql`.
- Port 8030; other local projects use 8000, 8001, 8010, 8020, 8131, 8200.
- Logins, all with password `password`: the admin from `UserSeeder` (Admin role); with demo data loaded, 20 `demo.<first>.<last>@example.com` users (User role).
- Mail goes to the log (`MAIL_MAILER=log`, see `storage/logs/laravel.log`).
- Optional keys in `.env`: `ANTHROPIC_API_KEY` / `ANTHROPIC_MODEL` for AI question/assessment generation; `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` for billing (the `/stripe/webhook` route rejects everything until the secret is set).

## Conventions

- Roles and permissions: `PermissionSeeder` is the source of truth (Admin and User roles, kebab-case permissions such as `access-admin-panel`, `manage-users`, `take-assessments`). It is idempotent and runs first in `DatabaseSeeder`; re-run it (`php artisan db:seed --class=PermissionSeeder`) after adding a permission. Admin routes use `permission:access-admin-panel`.
- Routes: all in `routes/web.php`. Admin routes are under the `admin` prefix with `auth`, `verified`, `CheckActiveStatus` and `ForcePasswordReset` middleware. `User` implements `MustVerifyEmail`, so seeded users need `email_verified_at`.
- Controllers: user-facing ones in `app/Http/Controllers`, admin ones in `app/Http/Controllers/Admin`.
- Team membership: `Team::members()` is a `belongsToMany(User)` over the `team_user` pivot with a `role` column holding a `TeamMemberRole` slug (`lead`, `member`, `observer`; validate with `Rule::exists('team_member_roles', 'slug')`). Member routes take the user's id as `{member}`. The team owner (`teams.owner_id`) can't be removed. Team owners invite members (`UserTeamMemberController`); admins add them directly (`Admin\AdminTeamMemberController`). Invitation emails link to `user.teams.invite.show` (GET), which sends people to My Teams to accept or decline (POST). Links in emails must always be GET routes.
- Practices (framework-agnostic): question categories are "practices". `question_category_team_framework` tags a category as a default for frameworks (no tags = every framework); `QuestionCategory::defaultForFramework()`. A team's own choice lives in `question_category_team` (`Team::practiceOverrides()`); no rows = it follows its framework's defaults. Always use `$team->practices()` / `practiceIds()`, and save with `$team->syncPractices()` (stores nothing when it matches the defaults). Draft assessments, templates and AI generation only use the team's practices. Default tags for the original categories: `App\Support\PracticeDefaults` (used by the migration and `QuestionCategorySeeder`). Admins edit tags under Assessment Library → Categories; teams pick practices on the team create/edit forms (`<x-team-practices>`).
- Team visibility: `teams.type` is `private` (default) or `public` (`Team::TYPES`, shown with `<x-team-visibility>`). Browse Teams lists public teams (`Team::public()`); private teams are invite-only and hidden. Join requests need `$team->acceptsJoinRequests()` (public and `open_to_join_requests`); public teams that aren't open show as "Invite only". Team pages stay owner/members only.
- Homepage: `/` (`HomeController@index`) shows the Coming Soon page (`home.blade.php`) until the `homepage_live` setting is on (Admin → Settings → Live homepage), then the landing page (`landing.blade.php`). Admins can preview it any time at `admin.homepage.preview`. Once live, `/about` redirects to the landing page's `#about` section, and every nav link is an in-page anchor. The landing page is standalone (no Bootstrap): `resources/css/landing.css` + `resources/js/landing.js` (light/dark theme saved in localStorage, mobile menu, 4-slide hero carousel). Its pricing section lists the active plans from Admin → Plans. Designs it came from: the "Radagile homepage concepts" artifact (concept A + slides from B, C, D).
- Design system: brand purple `#5B2A86`, lavender `#C9A8EA`, ink `#141414`, font Outfit. Bootstrap is themed in `resources/sass/_variables.scss`; brand CSS variables live in `_tokens.scss` (`--app-accent`, `--app-card`, `--app-soft`…); `_shell.scss` is the logged-in frame (purple sidebar `layouts.partials.sidebar`, top bar `layouts.partials.topbar`); `_dark.scss` remaps light-only utilities (`bg-white`, `bg-light`, `text-dark`, `text-*`) for dark mode. There's no AdminLTE or jQuery any more. `layouts.app`, `layouts.admin` and `layouts.user` are the same frame; public pages use `layouts.home` with the landing page's nav and footer (`site.nav`, `site.footer`, styled by `resources/css/landing.css`).
- Light/dark: `data-bs-theme` on `<html>`, set before paint by `layouts.partials.theme-init` (saved in localStorage `radagile-theme`, else the OS setting) and toggled by any `[data-theme-toggle]` button (`resources/js/theme.js`). Every new page must work in both: use `var(--bs-body-color)`, `var(--app-card)` etc. rather than hard-coded colours. Charts: `@include('layouts.partials.chartjs')` instead of a bare Chart.js `<script>`. Icons: Bootstrap Icons (`bi bi-*`, bundled) and Font Awesome (CDN).
- Legal: `/privacy` and `/terms` (`resources/views/legal`); company name, contact email, address, governing law and effective date come from `config/legal.php` (`LEGAL_*` env vars), placeholders until filled in. Error pages: `resources/views/errors/minimal.blade.php` restyles all of Laravel's (no DB calls in it).
- Services in `app/Services`: `AiQuestionGenerator` (Anthropic API via `config('services.anthropic.*')`), `AssessmentContextBuilder`, `TeamMaturityService`.
- Queued jobs in `app/Jobs`: `GenerateAssessmentQuestionBatch`, `RunDemoDataSeeder`.
- Seeding: `DatabaseSeeder` creates only the admin and reference data (permissions, settings, plans, team domains/frameworks/member roles, question categories). All sample users, teams, assessments, questions and invites come from `DemoDataSeeder`, so they can be removed in one click. Admin → Settings → Developer Tools generates (queued) and removes it, and shows what demo data exists via `DemoDataSeeder::status()`. Demo rows are identified by `demo.%@example.com` emails, `TEAM_NAMES` and `DEMO%` invite codes; keep `status()` and `tearDown()` in sync if the seeder creates anything new. Removal leaves the demo questions in the library. A starter library of 40 questions (5 per practice, 8 practices) ships via migrations `2026_12_09_000006` and `000007`, so even a fresh install has questions.
- Never call `env()` outside `config/`.

## Production

Self-managed DigitalOcean droplet at 137.184.2.45 (`ssh root@…`; Ubuntu 22.04, nginx, PHP 8.5-FPM from https://packages.sury.org/php/ via the `debsuryorg-repository-php` package, MySQL) serving https://radagile.com. App in `/var/www/laravel`, DB `radigiledb`, `QUEUE_CONNECTION=sync`, config/routes/views cached.

- Domains: both registered at GoDaddy, DNS for both at DigitalOcean (Networking → Domains). radagile.com is canonical; `deploy/nginx/production-current.conf` is the live nginx config (`/etc/nginx/sites-enabled/laravel`): http, www. and (www.)radigile.com all 301 to https://radagile.com. Let's Encrypt certs for both domains, renewed by certbot's nginx authenticator via the port-80 block (keep the redirect inside `location /`). Production `.env`: `APP_URL=https://radagile.com`, `SESSION_DOMAIN=radagile.com`. Email still sends via Mailgun as `email@radigile.com`.

- Deploy only merged `main`: `ssh root@137.184.2.45 'bash -s' < deploy/deploy.sh` (see `deploy/README.md`). Never edit files on the server.
- `composer.json` pins `config.platform.php` to 8.5.0 to match production. Don't commit a lock that needs a newer PHP than the server runs; raise the pin only after upgrading the server.
- PHP packages: the old `ppa:ondrej/php` is frozen and was removed (2026-12-09); `/etc/apt/sources.list.d/php.sources` points at packages.sury.org. Free support for PHP 8.5 on Ubuntu 22.04 ends **June 2027**: upgrade the Droplet to Ubuntu 24.04 (or 26.04) before then, then run `dpkg-reconfigure debsuryorg-repository-php` to update the repo's suite.
- Never call `env()` outside `config/`: config is cached in production, so it would return null.
- Seeders never run in production. Reference data the app needs there (e.g. team member roles) must be added by a migration that inserts missing rows without overwriting edits, like `2026_12_08_000001_insert_default_team_member_roles`.
- Other files in `deploy/` (nginx, PHP ini) are reference only; nothing applies them automatically.

`docs/AI-Chat-History/` holds old PhpStorm AI chat exports with production MySQL details. Do not commit it.
