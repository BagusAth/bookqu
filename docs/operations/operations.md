# Operations

How BookQu is run, deployed, verified and recovered. Statements here are facts from the repository unless marked **Target** (planned in `docs/work/`) or **Unknown** (not established in the repository — do not invent it). An operational capability counts as working only with evidence: command output, logs, a CI run, a successful smoke or restore test — never because a configuration file exists.

## 1. Environments

| Environment | Where | Notes |
|---|---|---|
| Local | Laragon (Windows, PHP 8.3 or newer), `composer run dev` (server, queue listener, Pail logs, Vite) | `.env` from `.env.example`; SingaPay sandbox by default |
| Test / CI | GitHub Actions `tests.yml` — PHP 8.3, Node 22; quality checks, then the suite on in-memory SQLite, MySQL 8 and MariaDB 11.4 | Runs on push to `integration`, on every PR, and before each production deploy |
| Staging | **Target** (BQ-017): `deploy-staging.yml` is ready and stays off until the repository variable `STAGING_ENABLED` is `true` | Needed before launch: sandbox payments, same hosting type |
| Production | HostData shared hosting, `bookqu.my.id` (`~/domains/bookqu.my.id/laravel`, web root `public_html`); PHP 8.4, MariaDB 11.4 (checked 2026-10-30) | Not launched to real customers yet; receives every push to `main`; last release 2026-11-23 |

Never copy production secrets into local or CI environments.

### SingaPay payments outside production

SingaPay sends a webhook only to the one URL registered in its dashboard, which a local or dev instance cannot receive (BQ-076). BookQu also asks SingaPay for the status itself (BQ-074): while the payment page is open, or when "Periksa Status" is clicked, a paid sandbox payment becomes `sukses` without a webhook. Point the instance at the sandbox merchant (`SINGAPAY_BASE_URL=https://sandbox-payment-b2b.singapay.id` with the sandbox credentials) and register the machine's public IP there. Other ways to test:

- **Simulate the webhook (no SingaPay needed):** create the booking or subscription checkout, then run `php artisan singapay:simulate-webhook <order_id>`. Use `--status=failed` or `--status=expired` for the other outcomes. The command signs a SingaPay-shaped notification with `SINGAPAY_CLIENT_SECRET` and runs it through the real webhook flow (`ProcessSingaPayWebhook` → Outcome intake → Payment lifecycle). It refuses to run when `APP_ENV=production`.
- **Receive real sandbox webhooks:**
  1. Expose the app with a tunnel; Laragon includes `ngrok`: `ngrok http 80`.
  2. Register `https://<tunnel-host>/api/webhooks/singapay/transaction` as the webhook URL of the SingaPay **sandbox** merchant. Never change the production merchant's URL.
  3. Register the dev machine's public IP with SingaPay. API calls from unregistered IPs fail with "IP address not registered".

## 2. Configuration

Production must have `APP_ENV=production`, `APP_DEBUG=false`, a stable `APP_KEY` (never rotated casually — it decrypts sessions and encrypted fields), and the real `APP_URL`. Drivers from `.env.example`: `DB_CONNECTION=mysql`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `FILESYSTEM_DISK=local`, `MAIL_MAILER=log` (development only).

Secrets come from the server `.env`, never from Git, frontend code or docs. After changing configuration: `php artisan config:cache`, then restart anything long-running.

### Production `.env` checklist (Tech Lead)

The values below describe what to fill in; they are not secrets. Verify on the server without copying values into PRs or logs.

| Name | Production value |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://bookqu.my.id` (exact, no path or trailing slash; customer access links require the request host to equal it) |
| `APP_KEY` | Keep the key that matches the database; back it up separately from the database (§6) |
| `LOG_LEVEL` | `warning` |
| `LOG_STACK`, `OPS_ALERT_EMAIL`, `OPS_ALERT_LEVEL` | `single,alert`, a monitored address, `error`: every error and unhandled exception is mailed through SMTP, once per message per 15 minutes and at most 20 mails per hour (BQ-173) |
| `DB_CONNECTION`, `SESSION_DRIVER`, `CACHE_STORE` | `mysql`, `database`, `database` |
| `SESSION_ENCRYPT` | `true` (the default since SEC-8): session data in the `sessions` table is encrypted with `APP_KEY`. Turning it on logs every user out once, because older unencrypted sessions can no longer be read |
| `QUEUE_CONNECTION` | `database` |
| `MAIL_MAILER` | `smtp` |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME` | Host, port and TLS scheme of the SMTP provider |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | Production SMTP credentials from secret storage |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | A verified sender address and `BookQu` |
| `PAYMENT_GATEWAY_DRIVER` | `singapay` (bookings and subscriptions in v1) |
| `PAYMENT_BOOKING_DEADLINE_MINUTES` | `15` |
| `PAYMENT_SUBSCRIPTION_DEADLINE_MINUTES` | `60` |
| `PAYMENT_SETTLEMENT_MARGIN_MINUTES` | `2` |
| `SINGAPAY_BASE_URL` | `https://payment-b2b.singapay.id` (the sandbox is `https://sandbox-payment-b2b.singapay.id`) |
| `SINGAPAY_CLIENT_ID`, `SINGAPAY_CLIENT_SECRET`, `SINGAPAY_API_KEY`, `SINGAPAY_ACCOUNT_ID` | The platform's live credentials |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | OAuth web client of Google sign-in (BQ-172), from the Google Cloud project `bookqu`; separate from `GOOGLE_CALENDAR_*` |
| `GOOGLE_REDIRECT_URI` | `https://bookqu.my.id/auth/google/callback`, registered exactly in the OAuth client. Locally `http://127.0.0.1:8000/auth/google/callback`, so local Google sign-in works only when the app is opened at that origin (Google does not accept `.test` hosts) |
| `GOOGLE_CALENDAR_CLIENT_ID`, `GOOGLE_CALENDAR_CLIENT_SECRET` | OAuth client of the Google Calendar integration; callback `/owner/settings/integrations/calendar/callback` on `APP_URL`. Without them the page shows the calendar as not available |
| `SUPPORT_WHATSAPP`, `SUPPORT_EMAIL`, `SUPPORT_HOURS` | Contacts on the owner's Bantuan page and the public pages (`config/support.php`) |
| `SUPPORT_PAYOUT_TIME` | How long a payout takes, shown on the public pages. Leave it out until it is decided; the sentence is then not shown |
| `PAYOUT_MIN_AMOUNT`, `PAYOUT_MAX_OPEN`, `PAYOUT_MAX_AMOUNT_PER_REQUEST`, `PAYOUT_MAX_REQUESTS_PER_DAY`, `PAYOUT_MAX_ACCOUNTS` | Payout limits; the defaults are Rp10.000, 1 open request, no cap, no daily limit, 3 accounts |
| `CUSTOM_DOMAIN_CNAME_TARGET`, `CUSTOM_DOMAIN_A_RECORDS` | What the DNS of a business's own domain must point to. With neither set, no domain is ever connected (§8) |
| `MODULE_<NAME>` | Leave out. Emergency switch to hide or lock one module (`docs/product/product.md` §8) |
| `TRUSTED_PROXIES` | Empty by default; set comma-separated verified IP/CIDR of the hosting proxy only if customer links answer 404 because HTTPS ends at a proxy |

Remove the obsolete `SINGAPAY_PAYMENT_EXPIRY_MINUTES`. Never set `TRUSTED_PROXIES=*` unless the origin is reachable only through trusted proxies; the setting lets Laravel read HTTPS from forwarded headers, and an empty value keeps ignoring headers from untrusted senders.

After filling it in, run `php artisan config:cache`. The Tech Lead also registers the server IP in the SingaPay whitelist and the Transaction Notif URL `https://bookqu.my.id/api/webhooks/singapay/transaction`, then sends one test e-mail through the queue to prove SMTP and the worker.

### Payment provider

```env
PAYMENT_GATEWAY_DRIVER=singapay        # or midtrans
SINGAPAY_BASE_URL=…  SINGAPAY_CLIENT_ID=…  SINGAPAY_CLIENT_SECRET=…  SINGAPAY_API_KEY=…
SINGAPAY_HMAC_VALIDATION_KEY=…  SINGAPAY_ACCOUNT_ID=
SINGAPAY_WEBHOOK_TOLERANCE_SECONDS=300  SINGAPAY_CUSTOMER_PAYS_FEE=false
MIDTRANS_MERCHANT_ID=…  MIDTRANS_CLIENT_KEY=…  MIDTRANS_SERVER_KEY=…
MIDTRANS_IS_PRODUCTION=false  MIDTRANS_IS_SANITIZED=true  MIDTRANS_IS_3DS=true
PAYMENT_BOOKING_DEADLINE_MINUTES=15  PAYMENT_SUBSCRIPTION_DEADLINE_MINUTES=60  PAYMENT_SETTLEMENT_MARGIN_MINUTES=2
```

One deadline per payment (ADR-0009): `payments.expired_at` is set from these values. The provider link, the slot hold, the sweep and the countdowns all follow it.

Webhook URLs to register with the providers: `https://bookqu.my.id/api/webhooks/singapay/transaction` and `https://bookqu.my.id/midtrans/webhook`.

Switching the active provider: set `PAYMENT_GATEWAY_DRIVER` → `php artisan config:cache` → verify a new booking checkout (SingaPay redirect or Midtrans Snap) and a subscription checkout. Existing payments keep their original provider for webhooks and status checks.

## 3. Deployment

`.github/workflows/deploy-production.yml` runs on every push to `main` (ADR-0015, BQ-018):

1. **Tests first.** The `tests` job calls `tests.yml` (quality checks, then the suite on SQLite, MySQL 8 and MariaDB 11.4). The `deploy` job needs it, so a red CI never deploys.
2. Build Vite assets on the runner and validate the manifest.
3. Archive the source (excluding `.git`, `.env*`, `node_modules`, `vendor`, `storage`, `public/build`) and the build; copy both to the server over SSH.
4. On the server, before anything changes:
   - back up `app`, `bootstrap`, `config`, `database`, `resources`, `routes`, `composer.*` and `public/build` to `deploy-backups/<timestamp>/`;
   - dump the database with `mysqldump --single-transaction --no-tablespaces` to `db-backups/bookqu-<timestamp>.sql.gz` (directory 700, file 600). Credentials are read from the live Laravel config into a temporary 600 client file, never the command line or the log. The dump must pass `gzip -t` and end with `Dump completed`, or the deploy stops before touching anything. Backups older than 14 days are deleted.
5. `php artisan down` on the old code first, so no request reaches new code before its migrations; replace the code; copy the static `public/` assets (`images/`, icons, …) to both `public_html/` and `laravel/public/` (BQ-174); all JavaScript is built by Vite into `public/build`; `composer install --no-dev --no-scripts --optimize-autoloader` (HostData disables `proc_open`, so Composer scripts are skipped); `migrate --force`; `optimize:clear`; `optimize`; `php artisan up`; `route:cache`. A newer push waits for a running deploy (`cancel-in-progress: false`); a failed deploy restores the old code, reinstalls its dependencies, puts the old `public/build` back in both `public_html/` and `laravel/public/`, and reports whether the two manifests match (BQ-179).
6. Health check: `curl https://bookqu.my.id` must return 2xx/3xx. On any failure after the swap, code and build are restored and the site is brought back up; the schema is **not** rolled back, except for the approved BQ-004 credential-data reversal below (see §6).

Uploaded images are served through the symlink `public_html/storage` → `laravel/storage/app/public`; `php artisan storage:link` would create it in `laravel/public` instead. Before the backup, the deploy creates or repairs that symlink and stops if `public_html/storage` is a real directory (its files must be merged into `storage/app/public` by hand first); after the swap it verifies the symlink and that every static file exists in both places (BQ-174).

Prerequisite: `mysqldump` on the server. Run the manual `test-ssh.yml` workflow once; it reports the PHP and `mysqldump` versions. Without `mysqldump` every deploy fails at the backup step, by design. Checked 2026-10-30: present as the MariaDB 11.4 client (PHP 8.4.27); the database server is MariaDB 11.4.10, which CI also tests (BQ-073).

Migrations must stay backward compatible with the previous release's code (expand → migrate data → contract in a later release), because a rollback restores code, not schema.

Before a rollback, let the mail queue run empty (`php artisan queue:work --stop-when-empty`): older code may not know a queued mail and could send a session reminder as a confirmation (BQ-207).

### BQ-200: duplicate slots before the release

The migration of the unique slot index stops the deployment while duplicates are left. Production does not have the check command before that release, so run these read-only queries there first. Both must return no rows:

```sql
SELECT idtenant, idlayanan, tanggal, jam_mulai, COUNT(*) FROM schedules GROUP BY idtenant, idlayanan, tanggal, jam_mulai HAVING COUNT(*) > 1;
SELECT idbooking, COUNT(*) FROM reviews GROUP BY idbooking HAVING COUNT(*) > 1;
```

Elsewhere, `php artisan data:find-duplicates` lists the same rows and `--remove-empty` deletes duplicate slots that have no booking to keep. When both slots have one, the Tech Lead decides; bookings are never moved automatically.

### BQ-004: tenant credential encryption release

Tech Lead-approved exception to ADR-0015: migration `2026_11_01_001033_encrypt_tenant_gateway_credentials` encrypts four tenant Midtrans client/server keys in place. Previous code expects plaintext and cannot run against these encrypted rows. Before releasing, verify the database dump, preserve the matching `APP_KEY`, pause queue/scheduler entry points and let running workers finish. Keep requests in maintenance mode during the migration and any reversal. Never print tenant keys or dump their model attributes into logs.

The migration expands the four columns to nullable TEXT, backfills plaintext without encrypting already valid ciphertext again, and purges the legacy tenant and public-projection cache namespaces. Database-cache purging includes retired slugs and preserves unrelated records. Other cache drivers remove current tenant slug/domain and public keys; if such a driver contains retired legacy slug keys, remove that namespace using its backend tooling before bringing requests back. Storefront caching now stores only an explicit public-field projection.

**Rollback to code from before BQ-004 must first run this migration's `down()` using the encryption-aware code and its matching key.** Record its batch from `php artisan migrate:status` and, while requests and workers remain stopped, run:

```bash
php artisan down
php artisan migrate:rollback --batch=<BQ004_BATCH> --path=database/migrations/2026_11_01_001033_encrypt_tenant_gateway_credentials.php --force --no-interaction
```

Only after successful decryption restore the old code, clear/rebuild its caches, restart workers with that code, and bring requests up. `down()` restores plaintext and removes tenant caches; columns stay TEXT to avoid truncating values written since deployment. Do not run the new encrypted-cast code against the restored plaintext rows. To return to new code later, rerun its migration before reopening traffic.

Automatic deployment rollback enforces this order for the first encryption release: when migrations started and the backup lacks this migration, enter maintenance and reverse the migration before copying old code. If reversal fails, keep maintenance mode and stop without copying old code; recover the correct key and complete reversal manually. Backups from later encrypted releases already contain the migration, so ordinary code rollback keeps ciphertext. No production rollback was executed as part of BQ-004; the rollback function is exercised with isolated shell fixtures and the data reversal with MySQL tests.

Remaining gaps:

| Gap | Item |
|---|---|
| No staging environment | BQ-017 |
| No scheduled backups and no restore drill on the server; until the daily cron is installed a copy exists only from the last deploy | BQ-019 |

Other workflows: `validate-deploy.yml` (manual: build and transfer test), `test-ssh.yml` (manual: SSH and deploy prerequisites).

## 4. Scheduler and queue

| Command | Schedule, WIB (`routes/console.php`) | Purpose |
|---|---|---|
| `ops:scheduler-heartbeat` | every minute | Record a timestamp in shared cache for the `/up` health check (retained for one day) |
| `bookings:expire-payments` | every minute | Reclaim booking and subscription payments past `expired_at` + settlement margin. It asks the payment's provider first: a success is applied, an unpaid answer expires the payment and cancels its bookings, and without a clear answer it asks again for up to 24 hours, also for payments already closed (ADR-0027; `--dry-run` available). A critical log entry "provider never answered for payment" means: compare that order with the provider's dashboard. Oldest first, at most 45 seconds per run; a payment that could not be checked waits 5 minutes (BQ-202) |
| `bookings:complete-ended` | hourly | Mark paid sessions completed 6 hours after they ended, for businesses that keep this on (FR-BOOKING-024) |
| `domains:check` | hourly | Check the DNS of every own domain again (BQ-154) |
| `bookings:remind-tomorrow` | hourly 09:00–16:00 | Email customers about their paid sessions of tomorrow, once per payment and day (BQ-207). The first run sends almost all; later runs pick up what failed, was moved to tomorrow or did not fit in the 45 seconds per run (`--dry-run` counts only) |
| `bookings:ask-reviews` | hourly 10:00–16:00 | Ask customers once for a review of the visit that ended yesterday, for plans with reviews (BQ-216). `--dry-run` counts without sending |
| `app:check-expired-subscriptions` | daily 00:00 | End trials and paid plans that ran out; remind at 7, 3 and 1 days before the end |
| `refunds:remind-open` | daily 00:00 | Remind the team of refund requests that still wait for a decision |
| `plans:apply-change` | daily 00:10 | Move businesses from a retired plan once their 30-day notice has passed |
| `slots:open-automatic` | daily 01:00 | Open slots from the opening hours for services with automatic opening (FR-SCHEDULE-015) |
| `data:prune` | daily 02:30 | Delete expired cache entries, customer access that expired over 90 days ago and failed jobs older than 30 days, 1,000 rows at a time. Booking logs, payments, refunds, activity logs and notifications are kept |
| `webhooks:prune` | daily | Delete webhook delivery records past their retention of 30 days |
| `owners:weekly-summary` | Monday 07:00 | Email the owner a summary of last week (FR-NOTIFICATION-008) |

Run by hand when needed:

| Command | Purpose |
|---|---|
| `plans:announce-change` (`--dry-run` first) | Tell businesses on a retired plan about the move; it follows by itself 30 days later. The Product Lead picks the day |
| `customers:link` | Give bookings written without a customer their customer row (ADR-0026) |
| `data:find-duplicates` | List duplicate slots (§3) |
| `admin:two-factor-reset <email>` | Reset an admin's two-step verification (§7) |

Implemented (ADR-0013, BQ-013/020): scheduled commands use named `Schedule::call()` callbacks calling `Artisan::call()` in-process, with cache-based `withoutOverlapping()` locks. No child process or `proc_open` is needed; `OperationsReadinessTest` fails on any `Schedule::command`. Each lock expires before the job's next run (10 minutes for every-minute jobs, 50 for hourly, 120 for daily and weekly), so a run the host kills cannot stop the job for a day (BQ-173).

The Tech Lead installs **two cron entries, each every minute**, in the HostData panel (not yet done):

```bash
cd ~/domains/bookqu.my.id/laravel && php artisan schedule:run >> /dev/null 2>&1
cd ~/domains/bookqu.my.id/laravel && php artisan queue:work --stop-when-empty --max-time=50 --tries=3 >> /dev/null 2>&1
```

Without the queue entry **no e-mail is sent**, including customer access links. Owner and trial notifications and the cancellation e-mail are queued after commit. Customer confirmation, invoice and reschedule mail goes through `SendManagementAccess`, which carries only the delivery id; the access link is minted when the job sends. Mailables that contain credentials are never `ShouldQueue`, so raw links never sit in the queue payload. The worker uses the database connection and stops when the queue is empty or its time limit is reached; target mail delay ≤1 minute when cron, queue capacity and SMTP are healthy.

Verification (BQ-020 is **in-progress**): run `php artisan schedule:list` to see the twelve callbacks and their schedules, wait for cron, open `/up`, then confirm one queued e-mail actually arrives. `/up` answers 500 when an existing heartbeat is **older than five minutes**; a fresh heartbeat or exactly five minutes answers 200. A heartbeat that never existed, expired after one day or was removed by a cache clear does not fail the check: a 200 alone does not prove cron is installed. The cache must be persistent and shared by CLI and web (`CACHE_STORE=database`).

If the worker stops, check `jobs` / `failed_jobs`, cron and logs; `/up` monitors the scheduler, not SMTP. The Tech Lead records cron and e-mail evidence before release. Never use `schedule:work` or a persistent worker on this shared hosting.

Retry failed jobs (`php artisan queue:failed`, `queue:retry`) only after confirming the job is idempotent — payment and refund work especially.

## 5. Mail and monitoring

Production needs a real mail transport (credentials, sender, test delivery) and an error alerting channel (BQ-021). The alert channel exists (BQ-173): with `LOG_STACK=single,alert` and `OPS_ALERT_EMAIL` set (§2), `App\Infrastructure\Logging\AlertMailHandler` mails every record at `OPS_ALERT_LEVEL` and above, including unhandled exceptions, synchronously through SMTP so it does not depend on the queue. It is **Target** until one alert mail is proven on the server. `storage/logs/laravel.log` keeps the full detail. Never enable `APP_DEBUG` in production to debug.

Configuration and the health check are ready; BQ-021 stays **in-progress** until the Tech Lead fills in SMTP, proves one test e-mail and enables a free UptimeRobot monitor on `https://bookqu.my.id/up` every five minutes. Application exception alerts and queue failures still need verification; a healthy uptime does not prove that e-mail works.

## 6. Backups and recovery

Every production deploy writes `~/domains/bookqu.my.id/db-backups/bookqu-<timestamp>.sql.gz` and `uploads-<timestamp>.tar.gz` (`storage/app`: gallery, logos, payout proofs; BQ-173) before migrating (§3) and keeps 14 days. A backup counts only after a successful restore test.

**Daily backup (BQ-019).** `scripts/backup.sh` writes the same two files to `db-backups/daily/` and keeps 14 days of the database and 7 of the uploads, removing old files only after the new ones are checked. It is a shell script because the hosting disables `proc_open`. **Target** until this cron line is installed and one file is seen on the server:

```bash
30 3 * * * bash ~/domains/bookqu.my.id/laravel/scripts/backup.sh >> ~/domains/bookqu.my.id/db-backups/backup.log 2>&1
```

These files are on the same server as the site, so download the newest pair to another place at least once a month.

**Restore check.** Create an empty database in the hosting panel, give the application's database user access to it, then run `bash scripts/restore-check.sh <backup.sql.gz> <empty database>`. It refuses the database of the application and any database that is not empty, restores the file, compares the number of tables and prints the rows of the main ones. Both scripts were proven locally on MySQL 8.4 on 2026-12-28; the drill on the server is open (BQ-019).

`APP_KEY` decrypts sessions and every encrypted column: bank accounts, integration tokens, webhook secrets and the admins' two-step secrets. An encrypted database backup is usable only with its matching `APP_KEY` (or that key retained in `APP_PREVIOUS_KEYS`). Back up the key separately in protected secret storage; do not commit it or include it in diagnostic output. Rotation requires a new `APP_KEY` plus the previous key in `APP_PREVIOUS_KEYS`, followed by config-cache rebuild and worker restart. Keep previous keys until all dependent database values and relevant backups can be decrypted without them; `key:generate` alone would make these values unreadable.

Restore a deploy backup (verified locally on MySQL 8.4 on 2026-10-30; take a fresh dump of the current state first):

```bash
cd ~/domains/bookqu.my.id/laravel && php artisan down
umask 077 && printf '[client]\nuser="%s"\npassword="%s"\nhost="%s"\n' '<DB_USERNAME>' '<DB_PASSWORD>' '<DB_HOST>' > ~/restore.cnf
gunzip -c ~/domains/bookqu.my.id/db-backups/bookqu-<timestamp>.sql.gz | mysql --defaults-extra-file=~/restore.cnf <DB_DATABASE>
rm ~/restore.cnf
```

Then restore the matching code from `deploy-backups/<timestamp>/` (or redeploy that commit), run `php artisan optimize`, `php artisan up`, and check §9. Restoring a dump overwrites everything written since it was taken: bookings and payment webhooks received after the dump must be reconciled from the provider dashboards.

When data looks inconsistent:

1. Stop further destructive actions.
2. Identify the affected domain and records; preserve logs.
3. Decide which side is authoritative (application vs payment provider).
4. Correct state through a controlled, recorded operation — not ad-hoc SQL as a first response.
5. Verify related records; record the root cause as a work item.

Protect data integrity first, then restore service. Never "fix" an incident by creating duplicate bookings, wrong payment states or cross-tenant access.

## 7. Incident playbooks

| Incident | Check, in order |
|---|---|
| Double booking, slot stuck, booking cancelled unexpectedly | booking → schedule → payment → tenant → logs → concurrent requests |
| Payment says paid but booking is not (or the reverse) | payment record → `provider` + `order_id`/`external_id` → provider dashboard → webhook log → booking states → refund |
| Queue not processing | `QUEUE_CONNECTION` → `jobs` / `failed_jobs` tables → worker cron → logs |
| Stale availability | cache keys `tenant:{id}:service:{id}:…` → missing invalidation → source query; clearing cache is diagnosis, not the fix |
| Suspected unauthorized access | endpoint and tenant → preserve logs → contain the path → rotate exposed tokens/credentials → fix → regression test → review related endpoints |
| Admin lost the authenticator and the recovery codes | confirm the request with the admin outside email (call or in person) → `php artisan admin:two-factor-reset <email>` → the password alone signs in until the admin turns two-step verification on again under Keamanan (BQ-177, BQ-193) |

## 8. Launch checklist

All must be checked before the first real customer (gate G5 in `docs/work/ROADMAP.md`):

- [ ] Every `launch-blocker: true` work item is `done`
- [ ] CI green on all four jobs (quality, SQLite, MySQL, MariaDB)
- [ ] Backup restore tested (BQ-019)
- [ ] Scheduler and queue running on the server (BQ-020)
- [ ] Production mail and error alerting working (BQ-021)
- [ ] Production payment credentials set, webhooks registered and tested end-to-end (BQ-022)
- [ ] `APP_DEBUG=false`, HTTPS enforced, `storage:link` present
- [ ] Every platform admin has a strong, unique password. Two-step verification is optional (D-031, BQ-193) and recommended: turn it on under Keamanan and store the recovery codes
- [ ] Security headers present (BQ-176): `curl -sI https://bookqu.my.id/` shows `Strict-Transport-Security`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` and `Permissions-Policy`, and the server does not add a second copy of them
- [ ] Sessions are encrypted (SEC-8): `php artisan config:show session.encrypt` prints `true`
- [ ] The server answers only its own hosts: `curl -sk -o /dev/null -w '%{http_code}' --resolve evil.example:443:<SERVER_IP> https://evil.example/forgot-password` must not return 200. Mailed auth links are built from `APP_URL` (BQ-173), but other pages would still render on a foreign host
- [ ] Client IPs are real: rate limits are per IP, so `laravel.log` and the `sessions` table must show different visitor IPs, not one proxy address (`TRUSTED_PROXIES`, §2)
- [ ] The hosting's bot check lets machines through. On 2026-12-25 `https://bookqu.my.id` answered non-browser clients with a "One moment, please…" page and status 200, which would swallow payment webhooks. Exempt `/midtrans/webhook`, `/api/*`, `/up`, `/robots.txt`, `/sitemap.xml` and `/build/*`, then prove it with `curl -s https://bookqu.my.id/robots.txt` (must print the real file) and one sandbox webhook
- [ ] The uptime monitor and the post-deploy check look for a text of the page, not only for status 200, because the bot check page also answers 200
- [ ] Own domains (BQ-154): `CUSTOM_DOMAIN_CNAME_TARGET` and/or `CUSTOM_DOMAIN_A_RECORDS` set, TLS certificates issued by the server for custom domains (for example on-demand certificates), and `php artisan domains:check` run right after the migration, because domains saved before BQ-154 do not resolve until a check connects them and their owners have added the `_bookqu` TXT record
- [ ] Smoke test: public home, `/demo`, `/early-access`, booking with payment, management link (view, reschedule, refund request), owner portal, subscription checkout
- [ ] Legal pages reviewed

## 9. After every deployment

For BQ-163, migrate before restarting scheduler workers. The migration sets the automatic-completion boundary to deployment time for enabled tenants, so older paid sessions remain for manual review (D-027). Each owner automation command reports tenant errors and continues. Booking logs use the application clock for new rows. Before interpreting older MySQL logs, inspect `@@session.time_zone` and `@@system_time_zone` through a read-only database query; older SQLite defaults were UTC. Do not apply a blanket offset to historical logs.

Application responds · owner login works · a public storefront loads with availability · a booking can start payment · scheduler and queue are alive · `laravel.log` shows no new critical errors.
