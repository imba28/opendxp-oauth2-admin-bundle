ARG PHP_VERSION=8.3
FROM opendxp/opendxp:php${PHP_VERSION}-latest

ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_MEMORY_LIMIT=-1

WORKDIR /var/www/html

ARG OPENDXP_VERSION=^1.5

# the oldest supported OpenDXP versions have security advisories, composer would refuse to install them
RUN composer create-project open-dxp/skeleton . --no-install --no-scripts --no-interaction \
    && composer config audit.block-insecure false \
    && composer config repositories.bundle '{"type": "path", "url": "/bundle", "options": {"symlink": true, "versions": {"imba28/opendxp-oauth2-admin-bundle": "dev-main"}}}' \
    && composer require --no-update \
        "open-dxp/opendxp:${OPENDXP_VERSION}" \
        "open-dxp/admin-bundle:${OPENDXP_VERSION}" \
        imba28/opendxp-oauth2-admin-bundle:dev-main

COPY composer.json /bundle/composer.json
RUN composer update --no-dev --no-scripts --no-interaction --prefer-dist

COPY tests/e2e/app/config/ config/
COPY tests/e2e/app/entrypoint.sh /usr/local/bin/e2e-entrypoint

ENTRYPOINT ["e2e-entrypoint"]
