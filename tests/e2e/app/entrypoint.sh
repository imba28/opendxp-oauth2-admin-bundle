#!/bin/sh
set -e

cd /var/www/html

if [ ! -f var/e2e-installed ]; then
    vendor/bin/opendxp-install --no-interaction \
        --admin-username admin --admin-password admin \
        --install-bundles OpenDxpAdminBundle
    bin/console assets:install public --no-interaction
    # the role mapped from the "cms-editors" group
    bin/console dbal:run-sql "INSERT IGNORE INTO users (parentId, type, name, active) VALUES (0, 'role', 'Editor', 1)"
    touch var/e2e-installed
fi

bin/console cache:clear --no-interaction

exec php -S 0.0.0.0:80 -t public
