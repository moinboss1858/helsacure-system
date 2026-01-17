##
# Dockerfile for the HelsaCure API service.  The API is built on
# top of Laravel and provides a JSON backend for the medicine
# ordering platform.  The image installs all the required PHP
# extensions, downloads the Laravel skeleton during build time and
# installs additional packages such as Laravel Scout and Meilisearch.
# It then overlays our custom application code from the `src` folder
# and configures both nginx and php‑fpm using supervisord.  At
# runtime the container exposes port 80 for HTTP traffic.  SSL
# termination is handled by the top‑level nginx reverse proxy.

FROM php:8.3-fpm-alpine

LABEL maintainer="HelsaCure DevOps"

# Install system packages and PHP extensions required by Laravel and PostgreSQL
RUN apk add --no-cache \
    nginx \
    supervisor \
    bash \
    curl \
    git \
    libpng-dev \
    libzip-dev \
    oniguruma-dev \
    postgresql-dev \
    openssl \
    tzdata \
 && docker-php-ext-install pdo pdo_pgsql mbstring zip \
 && rm -rf /var/cache/apk/*

# Install Composer (copied from the official composer image)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set the working directory
WORKDIR /var/www/html

# Install Laravel skeleton.  The composer command is run during build
# so that the vendor dependencies are baked into the image.  Using
# --no-dev speeds up the build and ensures the production
# dependencies are installed.  The installation happens before
# copying our source files so that our custom code can override
# skeleton files where necessary.
RUN composer create-project --prefer-dist --no-dev laravel/laravel . \
    && composer require laravel/scout meilisearch/meilisearch-php http-interop/http-factory-guzzle laravel/sanctum \
    && composer install --optimize-autoloader --no-dev

# Copy our application code into the container.  Files in the
# `src` directory override the default Laravel skeleton files and
# define our models, controllers, migrations and configuration.
COPY src/ ./

# Copy nginx configuration for serving the Laravel app
COPY nginx/default.conf /etc/nginx/conf.d/default.conf

# Copy supervisord configuration.  This file starts both php‑fpm and
# nginx in the same container.
COPY supervisord.conf /etc/supervisord.conf

# Expose port 80.  The top‑level nginx reverse proxy forwards
# requests to this port.
EXPOSE 80

# Run supervisord as the container entrypoint
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]