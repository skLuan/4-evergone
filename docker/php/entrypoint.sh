#!/bin/sh
# Arranque de los contenedores PHP (ADR-0007).
# En un clon nuevo no existen vendor/ ni .env: sin esto, `php artisan serve` muere al arrancar
# y `docker compose exec app ...` no se puede usar (el contenedor no está corriendo).
set -e

cd /var/www/html

if [ "${CONTAINER_ROLE:-app}" = "app" ]; then
    if [ ! -f .env ]; then
        echo "[entrypoint] .env no existe: copiando .env.example"
        cp .env.example .env
    fi

    if [ ! -f vendor/autoload.php ]; then
        echo "[entrypoint] vendor/ no existe: composer install (la primera vez tarda unos minutos)"
        composer install --no-interaction --prefer-dist --no-progress
    fi

    if ! grep -qE '^APP_KEY=.+' .env; then
        echo "[entrypoint] APP_KEY vacío: php artisan key:generate"
        php artisan key:generate --force
    fi
else
    # queue y otros servicios esperan a que `app` termine de instalar dependencias.
    while [ ! -f vendor/autoload.php ] || [ ! -f .env ]; do
        echo "[entrypoint] esperando a que app instale vendor/ ..."
        sleep 5
    done
fi

exec "$@"
