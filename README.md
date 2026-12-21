# orcabank.online

OrcaBank — a standalone Laravel 8 banking application, shipped as a Docker image
(PHP 8.1 + Apache + MySQL).

This repository is its own project: fresh history, its own database, its own mail
credentials and its own hosting. It shares no infrastructure with any other
deployment of the same application code.

## Stack

| Piece | Choice |
| --- | --- |
| Framework | Laravel 8 (`laravel/framework ^8.12`) |
| Runtime | `php:8.1-apache`, extensions installed in `Dockerfile` |
| Database | MySQL 8 |
| Assets | Committed and served from the repository root, not `public/` |
| Queue | `sync` — queued jobs run inline, no worker needed |

## Configuration

Copy `.env.example` to `.env` for local work. Production values:

| Variable | Notes |
| --- | --- |
| `APP_KEY` | Required. `echo "base64:$(head -c 32 /dev/urandom \| base64)"` |
| `APP_URL` | Public origin, e.g. `https://orcabank.online` |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `DB_HOST` `DB_PORT` `DB_DATABASE` `DB_USERNAME` `DB_PASSWORD` | This project's own MySQL only |
| `MAIL_MAILER` | `smtp` for `Mail::` sends; `log` writes them to the log and never delivers |
| `MAIL_HOST` `MAIL_PORT` `MAIL_USERNAME` `MAIL_PASSWORD` | Resend SMTP: `smtp.resend.com`, `465`, user `resend`, password = Resend API key |
| `MAIL_FROM_ADDRESS` | Verified sender at the mail provider |
| `RESEND_API_KEY` | Used by `app/Services/Mail/SystemMailer.php` |
| `RESEND_WEBHOOK_SECRET` | Inbound mail webhook `POST /api/webhooks/resend/inbound` |
| `ADMIN_EMAIL` `ADMIN_PASSWORD` | Applied on every boot by `php artisan admin:ensure` |
| `QUEUE_CONNECTION` | `sync` |
| `LOG_CHANNEL` | `stderr` in containers |

## Branding

`settings.site_name` and `site_title` are seeded from `APP_NAME` on the first
migration; change them later in Admin → Settings. The logo and favicon live in
`storage/app/public/photos/` (`default-branding-logo.png`,
`default-branding-favicon.png`), and the admin webmail PWA icons are
`images/orca-icon-192.png` and `images/orca-icon-512.png`.

## Local run

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

## Deploy

The image starts through `docker-entrypoint.sh`, which listens on `$PORT`, waits
for MySQL, runs `php artisan migrate --force` and applies `ADMIN_EMAIL` /
`ADMIN_PASSWORD`.

**Render** — `render.yaml` declares two services with project-specific names,
`orcabank-web` (Docker) and `orcabank-db` (MySQL). A blueprint sync creates them;
`APP_KEY`, `APP_URL`, `ADMIN_*` and the mail variables are left unsynced so you
fill them in the dashboard.

**Railway** — see `RAILWAY_DEPLOYMENT_GUIDE.md`; `railway.json` builds the same
`Dockerfile`.

Then point `orcabank.online` at the new service. A Vercel project cannot serve
this application: no PHP runtime, no Apache, no persistent MySQL.

Admin login is `/auth/login`; the webmail UI is `/admin/dashboard/mail`.

## Packaging a release zip

```bash
./scripts/package-branch.sh                 # dist/orcabank.online-main-<sha>.zip (+ .sha256)
./scripts/package-branch.sh --with-vendor   # also bundle composer install --no-dev
```

The archive is built from the commit with `git archive`, so uncommitted changes
never ship, and `.env` is never included.
