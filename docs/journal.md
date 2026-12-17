# Journal del proyecto

Una entrada por sesión, la más reciente al final. Formato: fecha · WP · qué se hizo · decisiones · pendientes · problemas · prompt de continuación.

---

## 2026-12-16 · WP-00 Bootstrap (Claude, sesión en claude.ai)

### Contexto previo (resumen de conversaciones anteriores)
- 8 dic: se creó en Notion la tarea "Migration to WordPress — Squarespace → Hostinger" con 14 sub-tareas (proyecto 4-evergone, tablero Tasks de The Lamb Studio). El cliente confirmó: plan de Squarespace vence el **9 feb 2027**; dominio en Squarespace **hasta 2030**.
- 9–14 dic: se descartó WordPress y luego Statamic (Core limitado a 1 usuario; Pro no se quiere pagar). Decisión: **Laravel + Filament**, un solo panel, páginas por bloques con bloque HTML para diseñadores. Ver ADR-0001 a ADR-0003.
- El cliente usa **FieldRoutes** como CRM/software de operación; la integración por API es objetivo (ADR-0004, WP-07).

### Qué se hizo
- Proyecto Laravel **13.48** + Filament **5.12** (panel `/admin`, color de marca `#1a4a2e`).
- Modelo `Page` (slug, status, blocks JSON, SEO) + `PageResource` con Builder y 4 bloques: `hero`, `html` (CodeEditor), `rich_text`, `cta`.
- Ruta pública catch-all, layout `<x-layouts.site>`, header/footer desde `config/site.php`, librería CSS `fe-*` v0, fuentes DM Sans / DM Serif Display auto-hospedadas vía `laravel-vite-plugin/fonts`.
- `users.role` (`admin`|`designer`) + `User implements FilamentUser`. Policies todavía no (WP-04).
- `PageSeeder` con las 10 páginas de producción (borrador parafraseado de la captura del sitio, con correcciones de auditoría aplicadas). Redirección 301 `/home` → `/`.
- Docker: `compose.yaml` + `docker/php/Dockerfile` (PHP 8.4) con app, queue, mysql, mailpit y vite.
- CI: `.github/workflows/ci.yml` (Pint + tests + build). Se quitaron los workflows del repo de Laravel.
- Docs: ADR-0001..0007, `architecture.md`, roadmap + WP-01..WP-12, inventario de producción, brief de diseñadores, este journal.
- Tests: 28 en verde (todas las URLs de producción responden 200, una sola `<h1>` por página, títulos sin marca repetida, borradores no públicos, panel accesible).

### Decisiones tomadas en la sesión
- **Builder nativo + modelo propio** en vez del plugin Fabricator (ADR-0002).
- Si una página no tiene bloque `hero`, la vista pone el `<h1>` con el título.
- Utilidades Tailwind permitidas para diseñadores declaradas con `@source inline()` (ADR-0003).

### Pendientes / riesgos
- **Docker no se probó en Windows** (la sesión no tenía Docker). Primer paso de WP-01.
- El bloque `html` imprime HTML sin sanear (WP-03). Solo usuarios de confianza en el admin hasta entonces.
- Textos de las páginas = borrador; el texto exacto sale del export XML de Squarespace (WP-09). Páginas legales tienen placeholder y `noindex`.
- Confirmar con el cliente: horario del sábado, página de Termites, acceso a la API de FieldRoutes, logo en SVG.
- La tarea de Notion todavía dice "Migration to WordPress": actualizarla al nuevo stack.
- Menú móvil del header no existe todavía (WP-02).

### CI solo al pasar a producción (ADR-0009, decidido por Lamb)
- Los minutos de Actions cuestan dinero. El workflow `CI` ahora corre solo en PRs hacia `main` (release `staging` → `main`) y a mano (`workflow_dispatch`); se quitaron los disparadores de push a `main`/`staging` y de PRs a otras ramas. `concurrency` cancela runs viejos del mismo PR.
- Dependabot: PRs contra `staging` y mensuales (antes semanales y contra `main`).
- Referencia: un run completo dura ~45 s (se factura 1 min).
- El flujo de ramas quedó en `AGENTS.md`.

### Prompt de continuación
> Estás en el repo `4-evergone` (Laravel 13 + Filament 5). Lee `CLAUDE.md`, la última entrada de `docs/journal.md` y `docs/plans/roadmap.md`. Sigue con **WP-01** (`docs/plans/wp-01-entorno-y-ci.md`): levanta el entorno con Docker en Windows, corrige lo que falle en `compose.yaml`/`Dockerfile`, sube el repo a GitHub y deja el CI en verde. Al terminar, actualiza el journal y el roadmap.

---

## 2026-12-16 · WP-01 Entorno Docker en Windows + GitHub + CI (Claude Code, desktop, worktree `wp-01-docker-windows`)

### Qué se hizo
Primer arranque real de `compose.yaml` + `docker/php/Dockerfile` en Windows 11 (Docker Desktop 28.3, Compose 2.39). La imagen PHP 8.4 compila sin cambios. Fallos encontrados y correcciones, en orden:

1. **Puerto 3307 ocupado.** `docker compose up` falla con `Bind for 0.0.0.0:3307 failed: port is already allocated` (otro proyecto local usa 3307). → Todos los puertos publicados se leen del `.env` con el valor anterior por defecto: `APP_PORT`, `FORWARD_DB_PORT`, `FORWARD_MAILPIT_DASHBOARD_PORT`, `FORWARD_MAILPIT_PORT`, `VITE_PORT` (documentados comentados en `.env.example`). En esta máquina: `FORWARD_DB_PORT=3317`.
2. **`app` y `queue` mueren al arrancar en un clon nuevo.** `php artisan serve` necesita `vendor/autoload.php`, que no existe todavía; el contenedor sale con código 255 y el paso documentado `docker compose exec app composer install` responde `service "app" is not running` (`queue` queda en bucle de reinicio). → Nuevo `docker/php/entrypoint.sh` (ENTRYPOINT de la imagen): en `app` copia `.env.example` si falta `.env`, corre `composer install` si falta `vendor/` y `key:generate` si `APP_KEY` está vacío; `queue` (`CONTAINER_ROLE=queue`) espera a que exista `vendor/` antes de arrancar.
3. **`vendor/` sobre el bind mount de `C:\` es inutilizable.** `composer install` tardó más de 16 min y abortó: `unzip` de `phpunit/phpunit` excedió el timeout de 300 s de Composer. → `vendor/` vive en un volumen de Docker (`fourevergone_vendor`) y `node_modules/` en otro (`fourevergone_node_modules`); el Dockerfile crea `/var/www/html/vendor` con dueño `app` para que el volumen herede permisos. Consecuencia: `vendor/` ya no se ve desde Windows (ver "Pendientes").
4. **Red lenta hacia GitHub.** No es un fallo del repo, pero explica los tiempos: el zip de phpunit (1,1 MB) tardó 18 s desde Windows y 74 s desde el contenedor. Con el volumen, el primer `composer install` completo tardó ~12 min, casi todo descarga. Las siguientes veces es instantáneo porque `vendor/` persiste en el volumen.

5. **`env_file: .env` rompía tests y `APP_KEY`.** Compose inyectaba el `.env` como variables reales del contenedor. Efectos comprobados: (a) PHPUnit no sobrescribe variables ya definidas, así que `php artisan test` corría con `DB_CONNECTION=mysql` contra la base de **desarrollo** (`RefreshDatabase` la migró; por eso las páginas sembradas empiezan en id 261); (b) el `APP_KEY` generado después del arranque no se veía (variable vacía inyectada) y 27/28 tests fallaban con `MissingAppKeyException`. → Se quitó `env_file`: Laravel lee `.env` del bind mount y Compose lo sigue usando para interpolar las credenciales de MySQL. Tras el cambio: 28/28 en verde con SQLite en memoria.
6. **`npm install` en el contenedor renombraba `package-lock.json`** (`"name": "app"`, por la carpeta `/app`). → `package.json` declara `"name": "4-evergone"`.

### Verificado en Docker (Windows)
- http://localhost:8000 (home sembrada, assets del build), `/lawn-service` 200, `/home` → 301.
- http://localhost:8000/admin: login con el usuario del seeder, listado de las 10 páginas y editor de "Home".
- http://localhost:8025: Mailpit recibe un correo directo y uno encolado (el worker `queue` lo procesa).
- `docker compose --profile frontend up -d vite`: el dev server responde en :5173 y `public/hot` apunta a `http://localhost:5173`. No se confirmó HMR editando un archivo (Vite no imprimió nada en el log).
- `php artisan test`: 28 tests en verde (~35 s; lento por el bind mount, aceptable). `pint --test`: 47 archivos OK.
- Tiempos: primer `composer install` ~12 min (red), `npm install && npm run build` ~75 s, admin en caliente ~0,5 s por página.

### Decisiones
- **ADR-0008 (Propuesto):** `vendor/` y `node_modules/` en volúmenes de Docker + entrypoint + sin `env_file`. Pendiente de aceptar por Lamb.
- Puertos del host configurables por `.env` con los mismos valores por defecto que antes.
- Repo en GitHub: `skLuan/4-evergone` privado (no existe una organización de The Lamb en la cuenta; los otros repos de The Lamb también están en la cuenta personal).

### Pendientes
- `vendor/` no es visible desde Windows: documentado en README/AGENTS (`docker compose exec app grep …` o `docker compose cp`).
- Aviso cosmético de Vite: `laravel:fonts` sugiere instalar `fontaine` para fallbacks optimizados (WP-02).
- Laravel Boost (paso 7b del WP, opcional) no se instaló.

### GitHub
- Repo privado https://github.com/skLuan/4-evergone con `main` (WP-00) y `staging` (= `main`). PR de este WP: https://github.com/skLuan/4-evergone/pull/1.
- **El CI no corrió:** GitHub no arranca el job (`tests` termina en `failure` sin pasos) con la anotación "The job was not started because recent account payments have failed or your spending limit needs to be increased". Es un problema de facturación de la cuenta `skLuan`, no del workflow. Lo resuelve el dueño de la cuenta en *Settings → Billing & plans*; después, re-ejecutar el run del PR.
- Resuelta la facturación, el CI del PR corrió el 17 dic: **verde** (checkout, PHP 8.4, Node 22, composer, build, Pint, tests). Hicieron falta tres reintentos: el cambio de facturación tardó en llegar a Actions.
- Dependabot abrió por su cuenta un PR que actualiza las acciones del workflow; queda por revisar.
- Antes de eso se reprodujo el workflow en contenedores limpios (checkout con `git archive`, Node 22 `npm ci && npm run build`, PHP 8.4 `composer install`, `.env.example` → `.env`, `key:generate`, `pint --test`, `php artisan test`): **todo en verde** (99 paquetes npm, build OK, Pint OK, 28 tests en 2,7 s).
- Proteger `main` (paso 8) queda para cuando el CI corra: si la cuenta es del plan gratuito, GitHub no permite reglas de protección en repos privados (hace falta Pro u organización con Team).

### Problemas de la sesión
- El agente esperó ~50 min con sondeos en primer plano (bucles `sleep` + `docker logs`) mientras Composer descargaba. Lección: lanzar la espera con `run_in_background` y dejar que avise, en vez de sondear.

### Prompt de continuación
> Estás en el repo `4-evergone` (Laravel 13 + Filament 5). Lee `CLAUDE.md`, la última entrada de `docs/journal.md` y `docs/plans/roadmap.md`. WP-01 está cerrado (Docker en Windows + repo `skLuan/4-evergone` + CI verde). PR #1 mergeado; `staging` = `main`. A partir de ahora las ramas salen de `staging` y sus PRs van a `staging` (ADR-0009: CI solo en el PR `staging` → `main`). Corre tests y Pint en Docker antes de cada push. Pendientes sueltos: que el usuario acepte o no ADR-0008 (vendor en volumen), proteger `main` si el plan de GitHub lo permite, revisar el PR de Dependabot de GitHub Actions. Después sigue con **WP-02** (tema: tokens, layout, header/footer, menú móvil, librería `fe-*`). Recuerda: en Docker, `vendor/` no está en Windows (`docker compose exec app grep … vendor/…`); en esta máquina MySQL está en 3317 (`FORWARD_DB_PORT`).
