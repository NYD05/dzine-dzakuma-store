#!/bin/sh
set -eu
port=${PORT:-8080}
case "$port" in *[!0-9]*|'') exit 1;; esac
if [ "${RAILWAY_VOLUME_MOUNT_PATH:-}" != /data ] || [ ! -d /data ]; then
    echo "Attach a persistent Railway volume at /data before starting." >&2
    exit 1
fi
chown www-data:www-data /data
chmod 700 /data
sed -i "s/^Listen 80$/Listen $port/" /etc/apache2/ports.conf
sed -i "s/\*:80>/*:$port>/" /etc/apache2/sites-available/000-default.conf
echo 'Options -Indexes' > /etc/apache2/conf-enabled/dzine.conf
exec apache2-foreground
