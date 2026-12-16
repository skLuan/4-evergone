# 4-evergone.com

Sitio web de **4-Evergone** (pest control y lawn care B2B en Palm Beach County), construido por The Lamb Studio con Laravel 13 + Filament 5. Reemplaza el sitio de Squarespace.

- Contexto y reglas para agentes: [`AGENTS.md`](AGENTS.md)
- Arquitectura: [`docs/architecture.md`](docs/architecture.md) · Decisiones: [`docs/adr/`](docs/adr)
- Plan: [`docs/plans/roadmap.md`](docs/plans/roadmap.md) · Bitácora: [`docs/journal.md`](docs/journal.md)
- Diseñadores: [`docs/designers/brief.md`](docs/designers/brief.md)

## Arranque local (Windows + Docker Desktop)

```powershell
cd C:\DockerWorkspace\4-evergone
copy .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose run --rm vite sh -c "npm install && npm run build"
```

| Qué | URL |
|---|---|
| Sitio | http://localhost:8000 |
| Admin | http://localhost:8000/admin (usuario y clave: `ADMIN_EMAIL` / `ADMIN_PASSWORD` del `.env`) |
| Emails (Mailpit) | http://localhost:8025 |
| MySQL desde el host | `127.0.0.1:3307` |

Desarrollo de estilos con recarga en vivo: `docker compose --profile frontend up -d vite`.

## Tests

```bash
docker compose exec app php artisan test
docker compose exec app vendor/bin/pint --test
```
