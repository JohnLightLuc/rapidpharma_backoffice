#!/bin/bash
set -e
cd /app

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY manquante. La créer avec « php artisan key:generate --show », puis l'ajouter dans Coolify."
    exit 1
fi

php_www() { runuser -u www-data -- php "$@"; }

# Le volume monté sur /app/storage est vide au premier démarrage
mkdir -p storage/app/private storage/app/public storage/logs storage/framework/{cache/data,sessions,views}
chown -R www-data:www-data storage

# Base propre au back office : seulement les sessions et le cache s'ils y sont rangés. Les données viennent de l'API.
if [ "$DB_CONNECTION" = sqlite ]; then
    [ -f "$DB_DATABASE" ] || runuser -u www-data -- touch "$DB_DATABASE"
    php_www artisan migrate --force
fi

php_www artisan optimize

php-fpm -F &
nginx -g "daemon off;" &

# Si PHP ou Nginx s'arrête, le conteneur s'arrête aussi et Coolify le relance
trap 'kill $(jobs -p) 2>/dev/null; exit 0' TERM QUIT INT
wait -n
exit 1
