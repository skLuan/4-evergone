# ADR-0007: Entorno local con Docker Compose

- **Estado:** Aceptado
- **Fecha:** 2026-12-16
- **Decide:** Lamb

## Contexto

- Las laptops del equipo (Windows, carpeta `C:\DockerWorkspace\`) no tienen PHP instalado; sí tienen Docker Desktop, Node y Git.
- Producción es Hostinger con MySQL/MariaDB.

## Decisión

`compose.yaml` propio (sin Laravel Sail, que necesita `vendor/` antes de arrancar):

| Servicio | Imagen | Uso |
|---|---|---|
| `app` | `docker/php/Dockerfile` (PHP 8.4 CLI + Composer + extensiones intl, zip, pdo_mysql, gd, bcmath, exif) | `php artisan serve` en el puerto 8000 |
| `queue` | misma imagen | `php artisan queue:listen` |
| `mysql` | `mysql:8.4` | base de datos de desarrollo |
| `mailpit` | `axllent/mailpit` | captura emails (UI en el puerto 8025) |
| `vite` | `node:22` | `npm run dev` con hot reload (puerto 5173) |

Los tests corren con SQLite en memoria (`phpunit.xml`), sin depender de MySQL.

## Consecuencias

- Todo comando de PHP en local se corre con `docker compose exec app ...` (ver `AGENTS.md`).
- Revisar si: el equipo instala PHP nativo, o Hostinger cambia de versión de PHP (actualizar el Dockerfile).
