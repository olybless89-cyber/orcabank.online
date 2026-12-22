# Agent notes — orcabank.online

## What this app is
OrcaBank: a Laravel 8 banking application (PHP 8.1, MySQL) deployed as a Docker
image. Assets are served from the repository root, not `public/`; `.htaccess`
blocks `.json`, so `resources/manifest.webmanifest` is served by a route in
`routes/web.php`.

The brand name is data, not markup: `settings.site_name` is seeded from
`APP_NAME` and every layout prints it. Logo and favicon are the files in
`storage/app/public/photos/`; admin PWA icons are `images/orca-icon-*.png`.

## Isolation rules
- This project gets its own MySQL instance. Never point it at another
  deployment's database: the boot entrypoint runs `php artisan migrate --force`
  and `php artisan admin:ensure`, which rewrites the admin login.
- Own mail credentials (`RESEND_API_KEY`, `MAIL_FROM_ADDRESS`, admin alert
  address). Sharing them means one brand mailing the other's customers.
- Own live chat key. `SMARTSUPP_KEY` is read through `config('services.smartsupp.key')`
  and the widget is skipped when it is empty; a copied key routes this site's
  visitors into the other brand's inbox. The key set on Render belongs to the
  OrcaBank account and differs from the one the other brand ships.
- Never push this code to a repository that auto-deploys a different site.

## Where it runs
- Build: `Dockerfile` (php:8.1-apache) + `docker-entrypoint.sh` (waits for MySQL,
  migrates, `php artisan admin:ensure`, then Apache on `$PORT`).
- Blueprint: `render.yaml` (`orcabank-web`, `orcabank-db`) or `railway.json`.
- Admin login: `/auth/login`. Webmail UI: `/admin/dashboard/mail`.
- Installable app: `resources/manifest.webmanifest` (served at
  `/manifest.webmanifest`) names it "OrcaBank Mail" and starts at the inbox. The
  scope is `/` on purpose — with `/admin/` a fresh install handed the login to the
  browser instead of keeping it in the app. Icons live in `images/`; the 180px and
  maskable files are generated from the 512px one.
- `QUEUE_CONNECTION=sync` in production, so queued jobs run inline; no worker.

## Mail
Two independent senders, both pointing at Resend:
- `Mail::` (contact form, password reset, welcome) uses SMTP. Credentials come
  from `MAIL_*` env; the `settings` table columns (`mail_server`, `smtp_host`,
  `emailfrom`, ...) override them when filled, so leave those blank in the admin
  UI or the two drift apart.
- `SystemMailer` (webmail, deposit/withdrawal notices) posts to the Resend API
  with `RESEND_API_KEY` and needs `mail_settings.from_email`; the row is not
  seeded, so a fresh database sends nothing until an admin saves the mail
  settings page once.

Receiving is Resend inbound, not IMAP: `POST /api/webhooks/resend/inbound`
verifies the Svix signature with `RESEND_WEBHOOK_SECRET`, fetches the message
from `/emails/receiving/{id}`, and files it in the webmail inbox. The domain's
MX record decides this, so any address at the domain lands in the inbox.
The same endpoint also updates delivery status from `email.sent`, `email.delivered`,
`email.bounced`, `email.complained` and `email.failed`.

### Production services (Render, team `STREET`, region frankfurt)
- `orcabank-web` — `srv-dckoahtbedkc73fu8sm0`, starter, docker, repo
  `olybless89-cyber/orcabank.online` branch `main`, `healthCheckPath: /`.
- `orcabank-db` — `srv-dcko9em1egvs73ac67h0`, starter, private service running
  `docker.io/library/mysql:8.0` with a 1 GB disk at `/var/lib/mysql`. Open ports
  must include 3306; the API defaults a new private service to 10000 only, which
  the app cannot reach.
- The repository is public, so Render clones it without the GitHub App — but then
  no push webhook exists and `autoDeploy` never fires. Deploy after a push with
  `POST /v1/services/<id>/deploys`, or install Render's GitHub App on the repo.
- `APP_URL` must match the host actually serving the site: layouts emit absolute
  `asset()` URLs, so a mismatch loads unstyled pages.

## Mail
- `app/Services/Mail/SystemMailer.php` posts to the Resend API and records a
  `mail_messages` row (deposit alerts, admin compose). Everything else uses
  Laravel's `Mail::` facade: welcome, password reset, contact form, withdrawals,
  ROI, subscriptions.
- `Mail::` sends need `MAIL_MAILER=smtp`. With `MAIL_MAILER=log` every message is
  written to the log and never delivered.
- Admin alerts go to `Settings::contact_email`. When it is blank the mail is
  dropped, so the contact handlers check it and return an error instead of a
  false success.

## Gotchas
- `dispatchAfterResponse()` returns void. Chaining `->onConnection()` on it throws
  `Call to a member function onConnection() on null` — the request 500s even
  though the mail still sends. Pin the connection with
  `$this->connection = 'sync';` in the job constructor instead.
- Every deploy invalidates sessions; re-login and re-fetch the CSRF token before
  POSTing.
- `ManageWithdrawalController::pwithdrawal()` overwrites `created_at` with
  `$request->date` (null when the field is blank), so approved/rejected
  withdrawals lose their real date.
- PHP CLI is available in the sandbox; `composer` and `vendor/` are not. `php -l`
  will not catch trait property conflicts, so check any class property that a
  `Queueable`/`Dispatchable` trait also declares.

## Packaging
`scripts/package-branch.sh` builds `dist/orcabank.online-main-<shortsha>.zip`
plus a `.sha256` from the commit, not the worktree.
