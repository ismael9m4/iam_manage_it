#!/bin/sh
set -e

# Ensure Laravel writable directories are owned by the php-fpm user (www-data).
# On bind-mounted volumes (Docker Desktop / WSL2) files default to root ownership,
# which prevents php-fpm from writing logs, sessions and compiled views.
chown -R www-data:www-data /var/www/html/storage \
    /var/www/html/bootstrap/cache 2>/dev/null || true

exec "$@"
