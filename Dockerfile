# AI Contribution: 10%
# Independent Contribution: 90%
# Estimates for this file. See README.md for the basis.
#
# AI-assisted sections:
# - Configured automated build checks
#
# Student input (requirements and testing, separate from coding):
# - I configured PHP and image conversion.
# - I selected PHP and approved Railway hosting.
FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libwebp-dev \
 && docker-php-ext-configure gd --with-webp --with-jpeg && docker-php-ext-install -j2 gd \
 && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www
COPY *.php ./
COPY public/ ./html/
COPY start.sh /usr/local/bin/dzine-start
RUN echo "upload_max_filesize=5M" > "$PHP_INI_DIR/conf.d/upload.ini" && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && echo "expose_php=Off" > "$PHP_INI_DIR/conf.d/zz-private.ini" \
 && chmod 755 /usr/local/bin/dzine-start && chmod -R a+rX /var/www/html \
 && php -r '$i=imagecreatetruecolor(8,8); exit(imagewebp($i,"/tmp/t.webp") && filesize("/tmp/t.webp")>0 ? 0 : 1);' && rm /tmp/t.webp \
 && php -r 'exit(extension_loaded("pdo_sqlite") && extension_loaded("curl") ? 0 : 1);' \
 && php checks.php && php uploadcheck.php
ENV DZINE_DATA_DIR=/data
CMD ["dzine-start"]
