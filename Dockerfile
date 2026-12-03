# DermaCare AI - web app (Laravel) container for cloud hosting (Render, Railway, Fly.io, a VPS, ...)
#
#   docker build -t dermacare-web .
#   docker run -p 8080:8080 -e PORT=8080 dermacare-web
#
# The AI Engine (ai-service/) is NOT included; it has its own Dockerfile.
# Without it the site still works: AI analysis reports "AI Engine unavailable"
# and the chatbot uses its simpler built-in matching.
FROM php:8.4-apache

# GD (with JPEG) is needed for the demo lesion images, zip for Composer
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev unzip \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install -j"$(nproc)" gd zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Serve the public/ folder and allow Laravel's .htaccess rewrites
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride All\n</Directory>\n' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel \
    && printf 'upload_max_filesize=20M\npost_max_size=25M\nmemory_limit=256M\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/dermacare.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP packages first so this layer is cached between deploys
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chmod +x docker/start.sh

CMD ["docker/start.sh"]
