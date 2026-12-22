# 4-evergone.com

Sitio web de **4-Evergone** (pest control y lawn care B2B en Palm Beach County), construido por The Lamb Studio con Laravel 13 + Filament 5. Reemplaza el sitio de Squarespace.

- Contexto y reglas para agentes: [`AGENTS.md`](AGENTS.md)
- Arquitectura: [`docs/architecture.md`](docs/architecture.md) · Decisiones: [`docs/adr/`](docs/adr)
- Plan: [`docs/plans/roadmap.md`](docs/plans/roadmap.md) · Bitácora: [`docs/journal.md`](docs/journal.md)
- Deploy a staging y producción: [`docs/deploy.md`](docs/deploy.md)
- Diseñadores: [`docs/designers/brief.md`](docs/designers/brief.md)

## Arranque local (Windows + Docker Desktop)

```powershell
cd C:\DockerWorkspace\4-evergone
copy .env.example .env
docker compose up -d --build
docker compose logs -f app        # la 1a vez instala vendor/ y genera APP_KEY; espera "Server running" (Ctrl+C para salir)
docker compose exec app php artisan migrate --seed
docker compose run --rm vite sh -c "npm install && npm run build"
```

- El primer arranque tarda varios minutos (descarga de Composer). `vendor/` y `node_modules/` viven en volúmenes de Docker, no en la carpeta de Windows (ADR-0008); las siguientes veces arranca al instante.
- Si un puerto ya está ocupado en tu máquina (por ejemplo, otro MySQL en 3307), cámbialo en `.env`: `APP_PORT`, `FORWARD_DB_PORT`, `FORWARD_MAILPIT_DASHBOARD_PORT`, `FORWARD_MAILPIT_PORT`, `VITE_PORT`.
- Si cambias `.env` no hace falta recrear contenedores: Laravel lo lee directo del disco.

| Qué | URL |
|---|---|
| Sitio | http://localhost:8000 |
| Admin | http://localhost:8000/admin (usuario y clave: `ADMIN_EMAIL` / `ADMIN_PASSWORD` del `.env`) |
| Emails (Mailpit) | http://localhost:8025 |
| MySQL desde el host | `127.0.0.1:3307` (o `FORWARD_DB_PORT`) |

Desarrollo de estilos con recarga en vivo: `docker compose --profile frontend up -d vite` (al terminar, `docker compose --profile frontend stop vite`; si el sitio sigue pidiendo assets a `:5173`, borra `public/hot`).

Leer el código de un paquete (no está en Windows): `docker compose exec app grep -rn "Builder" vendor/filament/forms/src`, o una copia de solo lectura para el IDE con `docker compose cp app:/var/www/html/vendor ./vendor`.

## Tests

```bash
docker compose exec app php artisan test
docker compose exec app vendor/bin/pint --test
```
