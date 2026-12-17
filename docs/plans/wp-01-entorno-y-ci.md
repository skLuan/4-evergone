# WP-01: Entorno local verificado + GitHub + CI

## Objetivo
Que cualquiera del equipo clone el repo en Windows, levante Docker y vea el sitio y el admin funcionando; y que cada push corra tests.

## Tareas
1. En `C:\DockerWorkspace\4-evergone`: `copy .env.example .env` y `docker compose up -d --build`.
2. `docker compose exec app composer install` · `docker compose exec app php artisan key:generate` · `docker compose exec app php artisan migrate --seed`.
3. `docker compose run --rm vite sh -c "npm install && npm run build"` (o `docker compose --profile frontend up -d vite` para desarrollo).
4. Verificar: http://localhost:8000 (home sembrada), http://localhost:8000/lawn-service, http://localhost:8000/admin (login con el usuario del seeder), http://localhost:8025 (Mailpit).
5. Corregir lo que falle en `compose.yaml` / `docker/php/Dockerfile` (se escribieron sin poder probarse en Windows) y anotarlo en el journal.
6. Crear el repo en GitHub (privado, organización de The Lamb), `git remote add origin …`, push de `main`; crear rama `staging`.
7. Verificar `.github/workflows/ci.yml` (ya escrito en WP-00, sin probar en GitHub): PHP 8.4, `composer install`, `npm ci && npm run build`, Pint, tests.
7b. Opcional: instalar Laravel Boost en Docker (`composer require laravel/boost --dev` + `php artisan boost:install`) para darle a los agentes guías y herramientas de Laravel. Revisar después que `AGENTS.md` y `CLAUDE.md` conserven nuestras secciones.
8. Proteger `main` (PR + CI verde).

## Criterios de aceptación
- [x] `docker compose up` desde cero funciona en Windows sin pasos manuales fuera de los de arriba.
- [x] `docker compose exec app php artisan test` en verde.
- [ ] CI verde en GitHub en el primer PR.
- [x] README actualizado si algún paso cambió.
