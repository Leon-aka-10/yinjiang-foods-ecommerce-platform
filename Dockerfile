# syntax=docker/dockerfile:1.7
FROM php:8.4-fpm-bookworm AS base
ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip curl default-mysql-client \
 && rm -rf /var/lib/apt/lists/* \
 && install-php-extensions pdo_mysql bcmath intl zip pcntl opcache redis gd exif
WORKDIR /var/www/html

# ---- local development image ----
FROM base AS dev
ARG UID=1000
ARG GID=1000
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/local.ini /usr/local/etc/php/conf.d/zz-local.ini
RUN groupadd -g ${GID} app && useradd -u ${UID} -g ${GID} -m -s /bin/bash app
USER app
