#!/bin/sh
# AI Contribution: 5%
# Independent Contribution: 95%
# Estimates for this file. See README.md for the basis.
#
# AI-assisted sections:
# - Configured scheduled backups.
#
# Student input (requirements and testing, separate from coding):
# - I configured Apache startup and persistent storage.
# - I specified the live hosting requirement and approved the move to Railway.
set -eu
port=${PORT:-8080}
case "$port" in *[!0-9]*|'') exit 1;; esac
if [ "${RAILWAY_VOLUME_MOUNT_PATH:-}" != /data ] || [ ! -d /data ]; then
    echo "Attach a persistent Railway volume at /data before starting." >&2
    exit 1
fi
# mod_php requires prefork. Enable exactly one Apache process manager.
for module in event worker; do
    rm -f "/etc/apache2/mods-enabled/mpm_$module.load" "/etc/apache2/mods-enabled/mpm_$module.conf"
done
a2enmod mpm_prefork
chown www-data:www-data /data
chmod 700 /data
sed -i "s/^Listen 80$/Listen $port/" /etc/apache2/ports.conf
sed -i "s/\*:80>/*:$port>/" /etc/apache2/sites-available/000-default.conf
echo 'Options -Indexes' > /etc/apache2/conf-enabled/dzine.conf
cat >> /etc/apache2/conf-enabled/dzine.conf <<'END'
<FilesMatch "(?i)(^\.|\.(sql|log|sh|pem|md|sqlite|key|env|db)$|^Dockerfile$)">
    Require all denied
</FilesMatch>
END
apache2ctl configtest
su -s /bin/sh www-data -c 'php /var/www/maintenance.php'
(while sleep 3600; do su -s /bin/sh www-data -c 'php /var/www/maintenance.php' || echo 'Maintenance failed' >&2; done) &
exec apache2-foreground
