# Imagen de desarrollo local (ADR-0007). Mantener la versión de PHP igual a la de Hostinger y CI.
FROM php:8.4-cli-bookworm

ARG UID=1000
ARG GID=1000

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip curl ca-certificates default-mysql-client \
    && rm -rf /var/lib/apt/lists/*

# Extensiones de PHP que necesitan Laravel 13 y Filament
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions intl zip pdo_mysql gd bcmath exif opcache pcntl

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY --chmod=755 docker/php/entrypoint.sh /usr/local/bin/app-entrypoint

# Usuario no root para que los archivos creados en el volumen no queden como root
RUN groupadd -g ${GID} app || true \
    && useradd -m -u ${UID} -g ${GID} -s /bin/bash app || true \
    && mkdir -p /var/www/html/vendor \
    && chown -R ${UID}:${GID} /var/www/html

WORKDIR /var/www/html
USER app

EXPOSE 8000
ENTRYPOINT ["app-entrypoint"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
