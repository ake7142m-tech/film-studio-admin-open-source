#!/bin/sh
set -eu

port="${PORT:-3000}"
case "$port" in
    ''|*[!0-9]*) echo "PORT must be an integer" >&2; exit 1 ;;
esac
if [ "$port" -lt 1024 ] || [ "$port" -gt 65535 ]; then
    echo "PORT is outside the supported range" >&2
    exit 1
fi

php artisan migrate --force
php artisan db:seed --force

# Autoscale instances may overlap; the scheduled command uses a shared lock.
php artisan schedule:work --no-interaction >/tmp/filmadmin-scheduler.log 2>&1 &

sed -i -E "s/^Listen[[:space:]]+[0-9]+/Listen ${port}/" /etc/apache2/ports.conf
sed -i -E "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${port}>/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
