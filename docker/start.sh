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

# Seule la base SQLite de cette application est créée ici : le schéma de l'API n'appartient qu'à l'API.
if [ "$DB_CONNECTION" = sqlite ]; then
    new=false
    [ -f "$DB_DATABASE" ] || { new=true; runuser -u www-data -- touch "$DB_DATABASE"; }
    php_www artisan migrate --force
    if $new; then php_www artisan db:seed --force; fi
fi

php_www artisan optimize

php-fpm -F &
nginx -g "daemon off;" &

# Si PHP ou Nginx s'arrête, le conteneur s'arrête aussi et Coolify le relance
trap 'kill $(jobs -p) 2>/dev/null; exit 0' TERM QUIT INT
wait -n
exit 1
