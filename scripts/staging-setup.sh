#!/usr/bin/env bash
# Prepares the staging folder on the hosting, once, before the first staging deploy (BQ-017).
# Create the HTTPS subdomain and an empty database with its own user in the hosting panel first.
#
#   bash staging-setup.sh https://staging.example.com /full/path/of/the/subdomain/folder
#
# It asks for the database login, writes a private .env with a new APP_KEY and points the subdomain at the release.
# It never overwrites an existing .env and never deletes files of the subdomain.
set -Eeuo pipefail
umask 077

URL="${1:?Name the staging address, for example https://staging.example.com}"
WEB_ROOT="${2:?Name the folder the subdomain serves}"
[[ "$URL" =~ ^https://[A-Za-z0-9.-]+$ ]] || { echo "Write the address as https://…, without a slash at the end." >&2; exit 1; }
[[ "$WEB_ROOT" = /* ]] || { echo "Write the full path of the subdomain folder, starting with /." >&2; exit 1; }
ROOT="$(cd "$HOME" && pwd -P)/bookqu-staging"
ENV_FILE="$ROOT/shared/.env"

if [ -e "$ENV_FILE" ]; then
  echo "$ENV_FILE exists already; it is left as it is."
else
  read -rp "Database name: " DB_NAME
  read -rp "Database user: " DB_USER
  read -rsp "Database password (not shown): " DB_PASS; echo
  [[ "$DB_NAME$DB_USER" =~ ^[A-Za-z0-9_]+$ ]] || { echo "The database name and user may hold letters, digits and _ only." >&2; exit 1; }
  [[ "$DB_NAME" != *"'"* && "$DB_PASS" != *"'"* ]] || { echo "Choose a database password without a single quote." >&2; exit 1; }
  mkdir -p "$ROOT/shared" "$ROOT/uploads" "$ROOT/releases"
  cat > "$ENV_FILE" <<ENV
APP_NAME="BookQu Staging"
APP_ENV=staging
APP_KEY=base64:$(php -r 'echo base64_encode(random_bytes(32));')
APP_DEBUG=false
APP_URL=$URL
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=info
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE='$DB_NAME'
DB_USERNAME='$DB_USER'
DB_PASSWORD='$DB_PASS'
SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
PAYMENT_GATEWAY_DRIVER=singapay
SINGAPAY_BASE_URL=https://sandbox-payment-b2b.singapay.id
SINGAPAY_CLIENT_ID=
SINGAPAY_CLIENT_SECRET=
SINGAPAY_API_KEY=
SINGAPAY_HMAC_VALIDATION_KEY=
SINGAPAY_ACCOUNT_ID=
ENV
  echo "Written: $ENV_FILE. Fill in the SingaPay SANDBOX values and the mail server there."
fi

if [ -L "$WEB_ROOT" ]; then
  ln -sfn "$ROOT/current/public" "$WEB_ROOT"
elif [ ! -e "$WEB_ROOT" ] || rmdir "$WEB_ROOT" 2>/dev/null; then
  ln -s "$ROOT/current/public" "$WEB_ROOT"
else
  echo "$WEB_ROOT is not empty. Look at its files, move them away and run this again." >&2
  exit 1
fi

cat <<NEXT
The folder is ready. GitHub secret STAGING_APP_ROOT: $ROOT
Cron, both every minute, after the first deploy:
  cd $ROOT/current && php artisan schedule:run >/dev/null 2>&1
  cd $ROOT/current && php artisan queue:work --stop-when-empty --max-time=50 >/dev/null 2>&1
Sample data, once after the first deploy:
  cd $ROOT/current && php artisan db:seed --class=PlanSeeder --force && php artisan db:seed --class=DemoAdminSeeder --force
NEXT
