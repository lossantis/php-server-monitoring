#!/usr/bin/env bash

set -euo pipefail

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_ROOT"

# Prefer php_apache, then a service name containing "php", then fall back to first service.
PHP_SERVICE="$(docker compose config --services | awk '
    $0 == "php_apache" { print; found=1; exit }
    /php/ && php == "" { php=$0 }
    END {
        if (!found && php != "") {
            print php
        }
    }
')"

if [ -z "$PHP_SERVICE" ]; then
    PHP_SERVICE="$(docker compose config --services | head -n 1)"
fi

if [ -z "$PHP_SERVICE" ]; then
    echo "Could not determine a compose service to run Composer in."
    exit 1
fi

echo "Using PHP/Composer service: $PHP_SERVICE"

echo "Stopping and removing existing containers, orphan containers, volumes and local project images..."
docker compose down --rmi local --volumes --remove-orphans

echo "Removing Composer dependencies..."
rm -rf vendor

if [ "${REMOVE_COMPOSER_LOCK:-0}" = "1" ] && [ -f composer.lock ]; then
    echo "Removing composer.lock to rebuild dependencies from scratch..."
    rm -f composer.lock
fi

echo "Rebuilding Docker images without cache..."
docker compose build --no-cache

echo "Starting containers..."
docker compose up -d

echo "Installing Composer dependencies from zero..."
docker compose exec "$PHP_SERVICE" composer install

echo "Current containers:"
docker compose ps

echo "Recent logs:"
docker compose logs --tail=80

echo "Rebuild completed successfully."

