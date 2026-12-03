# The PHP container that runs Laravel.
# Small Alpine Linux image with PHP 8.4, plus the extensions this app needs:
#   pdo_mysql  - lets Laravel talk to MySQL
#   zip, gd    - needed later by Laravel Excel (CSV) and dompdf (PDF reports)
FROM php:8.4-cli-alpine

RUN apk add --no-cache libzip-dev libpng-dev freetype-dev libjpeg-turbo-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install pdo_mysql zip gd

# Copy the Composer program out of the official Composer image.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Run as your normal user (uid 1000) so files created by artisan are not owned by root.
ARG UID=1000
RUN adduser -D -u ${UID} app
USER app

EXPOSE 8000
# First run: installs packages, creates the app key, migrates and seeds. Then starts the server.
CMD ["sh", "docker/app/start.sh"]
