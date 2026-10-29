# syntax=docker/dockerfile:1

ARG PHP_VERSION=8.5
ARG NODE_VERSION=22

FROM node:${NODE_VERSION}-bookworm-slim AS node

############################################
# Base: serversideup PHP-FPM + NGINX
############################################
FROM serversideup/php:${PHP_VERSION}-fpm-nginx AS base

USER root

RUN install-php-extensions intl bcmath

COPY --chmod=755 docker/php/entrypoint.d/ /etc/entrypoint.d/

############################################
# Development: adds Node (Vite + Wayfinder need PHP and Node together)
############################################
FROM base AS development

ARG USER_ID=1000
ARG GROUP_ID=1000

COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && mkdir -p /var/www/html/node_modules \
    && docker-php-serversideup-set-id www-data ${USER_ID}:${GROUP_ID} \
    && docker-php-serversideup-set-file-permissions --owner ${USER_ID}:${GROUP_ID} --service nginx

USER www-data

############################################
# Assets: install dependencies and build the frontend
############################################
FROM development AS assets

COPY --chown=www-data:www-data . /var/www/html

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && npm ci \
    && npm run build \
    && rm -rf node_modules

############################################
# Production
############################################
FROM base AS production

ENV PHP_OPCACHE_ENABLE=1 \
    AUTORUN_ENABLED=true \
    HEALTHCHECK_PATH=/up

COPY --from=assets --chown=www-data:www-data /var/www/html /var/www/html

USER www-data
