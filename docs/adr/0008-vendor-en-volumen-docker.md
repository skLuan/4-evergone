# ADR-0008: `vendor/` y `node_modules/` en volúmenes de Docker

- **Estado:** Propuesto
- **Fecha:** 2026-12-17
- **Decide:** Lamb

## Contexto

ADR-0007 monta todo el repo (`./`) en los contenedores. En la primera prueba real en Windows (WP-01, ver journal 2026-12-16):

- `composer install` sobre el bind mount de `C:\` tardó más de 16 min y abortó: `unzip` de `phpunit/phpunit` superó el timeout de 300 s de Composer.
- Cada request de Laravel/Filament carga cientos de archivos de `vendor/`; sobre el bind mount eso es lento.

## Decisión

`vendor/` vive en el volumen `fourevergone_vendor` (montado en `app` y `queue`) y `node_modules/` en `fourevergone_node_modules` (servicio `vite`). El código de la app sigue en el bind mount, así que los cambios se ven al instante.

Complementos del mismo arreglo:
- `docker/php/entrypoint.sh` corre `composer install` en el primer arranque (si `vendor/` está vacío) y `key:generate` si falta `APP_KEY`; `queue` espera a `app`.
- Los servicios PHP no usan `env_file`: Laravel lee `.env` del bind mount. Inyectarlo como variables del contenedor hacía que los tests ignoraran `phpunit.xml` y corrieran contra la base MySQL de desarrollo.

## Alternativas consideradas

| Opción | A favor | En contra |
|---|---|---|
| Bind mount de todo (ADR-0007 tal cual) | `vendor/` visible en Windows para el IDE y los agentes | Composer no termina; requests lentos |
| Repo dentro del disco de WSL (`\\wsl$\...`) | Rápido y `vendor/` visible | Cambia la carpeta de trabajo del equipo (`C:\DockerWorkspace`) |
| Excluir `C:\DockerWorkspace` del antivirus | Puede acelerar el bind mount | Cambio de seguridad en cada laptop; no resuelve la latencia de 9p |

## Consecuencias

- `docker compose up` desde un clon nuevo funciona sin pasos manuales; el primer arranque tarda lo que tarde la descarga de Composer.
- `vendor/` no aparece en Windows. Para leer código de un paquete: `docker compose exec app grep -rn "..." vendor/filament` o copiarlo con `docker compose cp app:/var/www/html/vendor ./vendor` (copia de solo lectura para el IDE; dentro del contenedor la tapa el volumen).
- `composer require` sigue siendo `docker compose exec app composer require ...`; `composer.json`/`composer.lock` sí están en el bind mount.
- `docker compose down -v` borra también `vendor/` y `node_modules/` (se reinstalan solos al volver a subir).
- Revisar si el equipo pasa a trabajar dentro de WSL o a una Mac/Linux, donde el bind mount es rápido.
