FROM php:8.4-apache
WORKDIR /var/www
COPY *.php ./
COPY public/ ./html/
COPY start.sh /usr/local/bin/dzine-start
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && chmod 755 /usr/local/bin/dzine-start \
 && php -r 'exit(extension_loaded("pdo_sqlite") && extension_loaded("curl") ? 0 : 1);' \
 && php checks.php
ENV DZINE_DATA_DIR=/data
CMD ["dzine-start"]
