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

### Prompt de continuación
> Estás en el repo `4-evergone` (Laravel 13 + Filament 5). Lee `CLAUDE.md`, la última entrada de `docs/journal.md` y `docs/plans/roadmap.md`. Sigue con **WP-01** (`docs/plans/wp-01-entorno-y-ci.md`): levanta el entorno con Docker en Windows, corrige lo que falle en `compose.yaml`/`Dockerfile`, sube el repo a GitHub y deja el CI en verde. Al terminar, actualiza el journal y el roadmap.
