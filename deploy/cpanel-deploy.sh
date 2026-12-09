#!/bin/bash
# Run by cPanel (.cpanel.yml) after each "Deploy HEAD Commit". Safe to run many times.
set -e
cd "$(dirname "$0")/.."
LOG=storage/logs/deploy.log
mkdir -p storage/logs
exec >>"$LOG" 2>&1
echo "=== Deploy $(date) commit $(git rev-parse --short HEAD 2>/dev/null)"

PHP=""
for p in /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php /usr/local/bin/php /usr/bin/php; do
  if [ -x "$p" ] && "$p" -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);' 2>/dev/null; then PHP="$p"; break; fi
done
[ -z "$PHP" ] && { echo "No PHP 8.2+ found"; exit 1; }
echo "Using $PHP ($($PHP -r 'echo PHP_VERSION;'))"

# Drop caches first: they hold absolute paths and break if the folder moves.
rm -f bootstrap/cache/config.php bootstrap/cache/routes-*.php bootstrap/cache/events.php

if [ ! -f .env ]; then
  cp deploy/env.production .env
  "$PHP" artisan key:generate --force
fi
[ -f database/database.sqlite ] || touch database/database.sqlite
mkdir -p storage/framework/{cache/data,sessions,views} storage/app/public bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache database

"$PHP" artisan migrate --force
"$PHP" artisan db:seed --force
rm -f public/storage
"$PHP" artisan storage:link || true
"$PHP" artisan optimize:clear
"$PHP" artisan optimize
echo "=== Done"
