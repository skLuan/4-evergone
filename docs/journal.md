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

---

## 2026-12-17 · ADRs 0010–0012 + WP-02 Tema (Claude Code, desktop, worktree `plan-adr`)

### Contexto
- WP-01 sigue en el PR https://github.com/skLuan/4-evergone/pull/1. El CI **todavía no corre**: el último run (16:20) volvió a fallar con "recent account payments have failed or your spending limit needs to be increased". Lo resuelve el dueño de la cuenta en *Settings → Billing & plans*.
- Esta rama (`claude/plan-adr-f644b0`) parte de la de WP-01 (`claude/wp-01-docker-windows-e809bc`), porque WP-02 depende de ella. **Mergear el PR #1 antes que el de esta rama.**

### ADRs nuevos (los tres en estado Propuesto)
- **ADR-0010**: front-end público con Blade + Tailwind y JS nativo mínimo, sin Alpine ni Livewire; fuentes vía `laravel-vite-plugin/fonts` (se descarta `public/fonts`); `/_styleguide` fuera de producción.
- **ADR-0011**: saneamiento del bloque HTML con `symfony/html-sanitizer`, lista permitida, al guardar y al renderizar. Hallazgo: Filament 5 ya instala el paquete y registra `HtmlSanitizerInterface` en el contenedor con una config que **permite `style`** en todo elemento. Nuestro saneador tiene que construir su propia config.
- **ADR-0012**: biblioteca de medios propia (`Media` + `MediaResource`, variantes WebP en cola con `intervention/image`, `media_id` en bloques, sin SVG). WP-03 y `architecture.md` se actualizaron para incluirla.

### WP-02: qué se hizo
- **Tokens** (`resources/css/app.css`): escala `brand-50…950` con `#1a4a2e` en 800, `ink`/`ink-muted`/`line`, acento `flag` `#f2c230` (solo foco sobre fondo oscuro y marcadores de pasos), radios `card`/`control`, foco visible global y `prefers-reduced-motion`.
- **Librería `fe-*` v1**: se agregaron `fe-section--tight`, `fe-stack`, `fe-split`, `fe-display`, `fe-subheading`, `fe-muted`, `fe-link`, `fe-card--accent`, `fe-quote`/`__author`, `fe-badge`, `fe-callout`, `fe-figure`, `fe-media`, `fe-steps`, `fe-faq` y `fe-table`. Utilidades permitidas: `+ text-balance`, `sr-only`, `mt-12`, `mb-12`.
- Dirección visual: sin eyebrows en mayúsculas, tarjetas con borde y sin sombra, botones de radio pequeño. Lo memorable: el teléfono como tipografía display gigante en la franja antes del footer.
- **Header**: enlace "Skip to content", sticky, marca como texto (falta el logo SVG), dropdown de Services con `<details>`, `aria-current` en la página actual, botón de llamada ("Call" en móvil) y **menú móvil** con `aria-expanded`/`aria-controls`, cierre con `Esc` y foco de vuelta al botón.
- **Footer**: franja de assessment con el teléfono grande, datos de contacto, horario en `<dl>`, tres columnas de navegación, aviso SMS, licencia y redes (con aviso "opens in a new tab" para lectores de pantalla).
- **JS** (`resources/js/app.js`, ~1 kB): menú móvil, un dropdown a la vez, clic fuera y `Esc`. Sin JS: `<html class="no-js">` oculta el botón del menú y la navegación queda en el footer.
- **`/_styleguide`**: todas las clases `fe-*`, 404 en producción.
- **Tests nuevos**: `ThemeTest` (nav completa y teléfono, menú accesible, `aria-current`, footer, sin CDNs, styleguide y su 404 en producción) y `DesignerBriefTest` (unit: brief ↔ CSS ↔ styleguide 1:1). Total: **37 tests en verde**, Pint OK.

### Verificado
- En navegador con build de producción (servidor aparte en :8010 para no tocar los contenedores de WP-01): home, `/lawn-service` y `/_styleguide` a 375, 800, 1280 y 1366 px. Menú móvil abre y cierra; dropdown y `Esc` funcionan; sin scroll horizontal en móvil.
- **No verificado**: Lighthouse (no hay Chrome con Lighthouse en el entorno). Medirlo en staging.

### Cómo se trabajó con Docker desde un worktree
- `compose.yaml` fija `name: fourevergone`, así que `docker compose up` desde otro worktree **reemplaza** los contenedores del otro. Para no pisarlos: `docker compose run --rm --no-deps app …` (tests, Pint) y `docker compose run --rm --no-deps vite npm run build`, que reusan los volúmenes `vendor` y `node_modules`. Para ver el sitio: `docker compose run -d --rm --no-deps --name fourevergone-wp02-preview -p 8010:8000 app php artisan serve --host=0.0.0.0 --port=8000`.

### Pendientes
- Aceptar o cambiar ADR-0008, 0010, 0011 y 0012 (Lamb).
- Logo en SVG y favicon (cliente). Copy de la franja del footer ("Request a property assessment…") es nuestra: confirmarla con el cliente o reemplazarla en WP-09.
- Lighthouse móvil ≥ 90 (WP-02, al tener staging).
- CI de GitHub (facturación) y merge del PR #1.

### Prompt de continuación
> Estás en el repo `4-evergone` (Laravel 13 + Filament 5). Lee `CLAUDE.md`, la última entrada de `docs/journal.md` y `docs/plans/roadmap.md`. WP-01 (PR #1) y WP-02 (rama `claude/plan-adr-f644b0`) están hechos pero sin mergear; si el CI ya corre, mergea primero el PR #1 y luego el de WP-02, con OK del usuario. Pregunta si se aceptan ADR-0008 a ADR-0012. Luego sigue con **WP-03** (`docs/plans/wp-03-bloques.md`) según ADR-0011 y ADR-0012: saneador propio (no resolver `HtmlSanitizerInterface` de Filament, que permite `style`), biblioteca de medios y bloques usando las clases de `/_styleguide`. Para correr Docker desde un worktree usa `docker compose run --rm --no-deps …` (ver journal 2026-12-17).

---

## 2026-12-17 (2) · WP-03 Bloques, saneamiento y biblioteca de medios (Claude Code, desktop, worktree `plan-adr`)

### Qué se hizo
- **Saneador** `App\Support\HtmlSanitizer` (ADR-0011) con `symfony/html-sanitizer` y **config propia** (la de Filament permite `style`). Lista permitida de elementos y atributos, `h1` → `h2`, imágenes e iframes solo del propio dominio o de YouTube/Vimeo/Google Maps. Se aplica al guardar (`dehydrateStateUsing` del `CodeEditor`) y al renderizar. Registrado como singleton.
- **Biblioteca de medios** (ADR-0012): tabla `media`, modelo `Media` (metadatos al guardar, URLs relativas, `pagesUsing()`), `MediaResource` en `/admin/media` ("Upload image", alt obligatorio, columna "URL for HTML blocks" copiable, borrado bloqueado si una página usa la imagen), job `GenerateMediaVariants` (WebP 640/1024/1600 sin agrandar, `intervention/image` v4 + GD) y componente `<x-media :id :eager>` con `srcset`.
- **10 bloques nuevos**: `stats`, `feature_grid`, `steps`, `comparison`, `case_study`, `before_after`, `testimonials`, `faq`, `service_area`, `video`. Campos comunes en `BlockFields` (eyebrow/heading/intro, fondo White/Soft green/Brand green, selector de imagen). `hero` acepta imagen opcional (se carga `eager` + `fetchpriority="high"`). El bloque `form` pasa a WP-06 (anotado en su plan).
- Bug previo corregido: `hero` y `cta` fallaban con `Undefined array key` si faltaba la URL del botón.
- Limpieza: se borró `app/Enums/Enums/UserRole.php` (enum vacío que quedó de WP-00).
- Dependencias: `intervention/image ^4.4`; `symfony/html-sanitizer ^7.4` declarado en `composer.json` (Composer propuso 8.x, que exige PHP 8.4 y mezclaba versiones con el resto de Symfony 7.4).
- Tests: `HtmlSanitizerTest` (18), `MediaLibraryTest` (8), `BlocksTest` (5; falla si un bloque registrado no tiene muestra). **68 tests en verde**, Pint OK.

### Verificado en navegador (preview en :8010)
- Página demo con los 12 tipos de bloque: se ve bien en escritorio; variantes WebP servidas.
- Admin: `/admin/media` lista la imagen con su URL; intentar borrarla estando en uso muestra "This image is in use" y no la borra; el editor de páginas carga los 12 bloques sin errores de consola y guarda ("Saved").
- Los datos demo (página y la imagen) se borraron al terminar. La base de desarrollo quedó con la migración `media` aplicada.

### Problemas / lecciones
- **Cola compartida entre worktrees**: la base de desarrollo y el worker `queue` son los de WP-01. El worker tomó el job `GenerateMediaVariants` y falló (la clase no existe en el código de WP-01). Se generaron las variantes con `dispatchSync` y se borró ese `failed_job`. Mientras haya dos worktrees con la misma base, los jobs nuevos de una rama los puede tomar el worker de la otra.
- En el preview la miniatura del admin no se ve porque `APP_URL` apunta a :8000 (Filament usa la URL del disco). Con el `APP_URL` correcto no pasa.
- `composer audit` reporta un aviso alto en `guzzlehttp/guzzle` (proxy por header en CLI, sin CVE): ya estaba antes de esta sesión; actualizar con `composer update guzzlehttp/guzzle`.

### Pendientes
- Aceptar o cambiar ADR-0008, 0010, 0011 y 0012 (las dos últimas ya están implementadas tal como se propusieron).
- PR de WP-02 + WP-03 hacia `staging` (ADR-0009: los PRs de trabajo van a `staging`; el CI solo corre en el release `staging` → `main`). Antes de abrirlo se rebasó sobre `staging` (que ya tiene WP-01 por el PR #1, mergeado el 17 dic) y **los ADR de esta rama se renumeraron 0009–0011 → 0010–0012**, porque `main` ya tenía un ADR-0009 (CI). Los textos de las entradas anteriores ya usan los números nuevos.
- Lighthouse (WP-02), logo SVG (cliente), copy de la franja del footer.
- `rich_text` usa el renderizador de Filament, cuyo saneador permite `style` (riesgo bajo: solo CSS). Revisar en WP-04 al abrir el admin a diseñadores.

### Prompt de continuación
> Estás en el repo `4-evergone` (Laravel 13 + Filament 5). Lee `CLAUDE.md`, la última entrada de `docs/journal.md` y `docs/plans/roadmap.md`. WP-01 está en `main`/`staging`; WP-02 y WP-03 están en el PR de la rama `claude/plan-adr-f644b0` hacia `staging` (mergearlo con OK del usuario). Las ramas nuevas salen de `staging` y sus PRs van a `staging` (ADR-0009). Sigue con **WP-04** (`docs/plans/wp-04-admin-roles-versiones.md`): policies admin/designer (incluye `MediaResource`: el diseñador sube y edita imágenes; decidir si puede borrar), `UserResource`, flujo borrador → publicado, `page_versions` con restaurar y preview firmada. Antes de dar acceso a diseñadores, decide qué hacer con `rich_text` (renderizador de Filament permite `style`). Para Docker desde un worktree: `docker compose run --rm --no-deps …`; ojo que el worker `queue` corriendo es el de otro worktree (ver journal 2026-12-17 (2)).

---

## 2026-12-22 · WP-08 (parte 1): guía de deploy y workflows (Claude Code, desktop)

### Qué se hizo
- **`docs/deploy.md`**: cómo desplegar a staging y a producción, versiones, rollback, arreglo urgente, qué hacer si falla y configuración única de GitHub y Hostinger.
- **ADR-0013** (Aceptado): producción se publica con un tag `vX.Y.Z` sobre `main`, después del merge; el tag sustituye la aprobación manual de ADR-0005. El trabajo sale de `develop` y vuelve a `develop` (antes `staging`, ADR-0009).
- **`ci.yml`**: el PR a `main` falla si no viene de `staging`.
- **`deploy.yml`** (nuevo): push a `staging` → staging; tag → producción; a mano → rollback. Apagado hasta definir `STAGING_DEPLOY_ENABLED` / `PRODUCTION_DEPLOY_ENABLED`.
- Dependabot apunta a `develop`. `AGENTS.md`, `architecture.md`, WP-08, WP-11, roadmap y prompts actualizados.

### Verificado
- `actionlint` sin avisos. Validaciones de rama y tag probadas en local, casos buenos y malos.
- Deploy simulado dos veces en un contenedor desechable (SSH sustituido por un shell local, SQLite, `composer --no-dev`): `.env`, medios, `public/storage` y `.well-known` sobreviven; los archivos viejos se borran; home, `/lawn-service` y `/admin/login` responden 200 y `/_styleguide` 404.
- 68 tests y Pint en verde.

### No verificado
- El deploy real: no hay hosting ni secrets. Los pasos de Hostinger marcados con (✱) en la guía son suposiciones por comprobar.
- El workflow no se ha ejecutado en GitHub.

### Problemas / lecciones
- `/up` responde 200 aunque el sitio esté en mantenimiento: el health check también pide `/admin/login`.
- El repo está **público** en GitHub, aunque las entradas anteriores dicen privado. Decisión abierta en el roadmap.

### Pendientes
- Publicar `develop` en `origin`: Dependabot y los PRs de trabajo ya apuntan a ella.
- Crear rulesets y environments en GitHub. Sin el ruleset, `main` sigue aceptando merges con el CI en rojo.
- Resto de WP-08: hosting, secrets, cola en `routes/console.php`, email.

### Prompt de continuación
> Estás en el repo `4-evergone` (Laravel 13 + Filament 5). Lee `CLAUDE.md`, la última entrada de `docs/journal.md`, `docs/plans/roadmap.md` y `docs/deploy.md`. Las ramas salen de `develop` y vuelven a `develop` (ADR-0013). WP-04 está en curso en la rama `claude/wp-04-admin`. Para seguir con WP-08 hace falta el hosting de staging: configura GitHub y Hostinger según la guía, programa la cola en `routes/console.php`, enciende `STAGING_DEPLOY_ENABLED`, haz el primer deploy a staging, prueba un rollback y corrige la guía con lo que Hostinger haga distinto.

---

## 2026-12-22 · WP-04 Roles, publicación, versiones y preview (Claude Code, desktop, rama `claude/wp-04-admin`)

### Revisión previa
- `staging` = PR #3 (WP-02 + WP-03 de la rama `claude/plan-adr-f644b0`), con 68 tests y Pint en verde. `develop` (local) tiene el mismo contenido.
- **WP-02 se hizo dos veces.** Otra sesión lo repitió el 20 dic en `claude/continuemos-con-el-plan-1a09f8` (commit `18fc249`, solo local, nunca se subió) porque ese worktree salió de una base sin el PR #3. Vale el de `staging`; esa rama se puede borrar. Lección: `git fetch` y `gh pr list` antes de elegir el WP.

### Qué se hizo
- **ADR-0014 (Propuesto):** guardar nunca cambia el sitio público. Editar una página publicada deja los cambios en `pages.draft` hasta que un admin publica. El plan original ("designer guarda `draft`") habría sacado la página del aire en cada edición.
- **Policies** (`app/Policies`): designer ve, crea y edita páginas e imágenes; publicar, despublicar, borrar y gestionar usuarios es de admin. El designer tampoco **reemplaza** el archivo de una imagen, porque cambiaría páginas ya publicadas; sí edita el alt.
- **Usuarios** (`/admin/users`, solo admin): sin contraseña escrita se envía una invitación por correo para elegirla. Si el correo falla, el usuario queda creado y se avisa en pantalla. "Forgot password?" activado en el login. Nadie cambia su propio rol ni se borra.
- **Editor:** *Preview*, *Publish*, *Discard changes*, *Unpublish*; subtítulo con el estado; etiqueta y filtro "Unpublished changes" en la lista. Se quitó la pestaña *Publishing*.
- **Historial** (`page_versions`): autor, evento, preview y restaurar. Las páginas anteriores a la tabla guardan su original antes del primer cambio.
- **Preview:** `/preview/pages/{page}` firmada, 30 min, `noindex` y sin caché; se puede compartir con el cliente sin cuenta.

### Problemas encontrados y corregidos
- Home y otras páginas sembradas **no se podían guardar en el admin**: su meta title supera el máximo de 70. Ahora el máximo es 120 y la ayuda avisa que Google muestra unos 60.
- Las URLs de botones de los bloques aceptaban `javascript:`. Ahora se validan (`BlockFields::url()`).
- `rich_text` permitía `style` (pendiente de WP-03): ahora pasa por `App\Support\HtmlSanitizer`.

### Verificado
- **91 tests** en verde y Pint OK; `PagePublishingTest` también contra un MySQL 8.4 desechable.
- En navegador, con base SQLite aparte: un designer edita About y guarda, `/about` no cambia, la preview sí; el admin publica y `/about` cambia. Sin errores de consola.
- **No verificado:** el correo de invitación recibido en una bandeja real (solo tests); restaurar desde el navegador (solo tests).

### Notas de entorno
- Migración nueva: ya aplicada en la base de desarrollo de esta laptop; en otra, correr `docker compose exec app php artisan migrate`.
- Correr partes de la suite en paralelo necesita un `TEST_TOKEN` distinto por proceso: `Storage::fake` comparte carpeta y un proceso borra las imágenes del otro.
- En Git Bash, `-e DB_DATABASE=/tmp/x` se convierte en ruta de Windows: usar `MSYS_NO_PATHCONV=1`.

### Merge a `develop`
- WP-04 y WP-08 crearon cada uno un ADR-0013. El de WP-08 (producción por tag) conserva el número; el de WP-04 pasa a **ADR-0014**. El mensaje del commit de WP-04 puede citar el número viejo.

### Pendientes
- Aceptar o cambiar ADR-0008 y 0010 a 0012 y 0014 (Lamb).
- Un solo borrador por página: si dos personas editan a la vez, gana la última que guarda (la otra queda en el historial).
- WP-08: `APP_URL` y proxy HTTPS bien configurados en Hostinger; el enlace de invitación usa firma absoluta.
- Siguen: Lighthouse, logo SVG, aviso de `guzzlehttp/guzzle`, PR #2 de Dependabot.

### Prompt de continuación
> Estás en el repo `4-evergone` (Laravel 13 + Filament 5). Haz `git fetch` y `gh pr list`; lee `CLAUDE.md`, la última entrada de `docs/journal.md` y `docs/plans/roadmap.md`. WP-04 ya está en `develop`: las ramas salen de ahí y vuelven ahí (ADR-0013). Sigue con **WP-05** (`docs/plans/wp-05-seo.md`, ADR-0006). Ojo: el contenido de una página publicada se edita con `Page::saveContent()` y se publica con `publish()` (ADR-0014); si cambia el slug al publicar, WP-05 debería crear la redirección 301 desde `Page::publish()`.

---

## 2026-12-22 · WP-05 SEO técnico (Claude Code, desktop, rama `claude/wp-05-seo-cd89e3`)

### Qué se hizo
- El worktree salió de una base vieja (WP-01); se adelantó a `develop` antes de empezar.
- **Head:** descripción, canónica, Open Graph y tarjeta de X. Si faltan, la descripción sale del subtítulo del hero y la imagen social, de su foto. Las URLs usan `APP_URL`, no el host del visitante.
- **JSON-LD:** negocio, sitio, página, `Service`, migas y `FAQPage` desde el bloque `faq`.
- **`/sitemap.xml`** (publicadas, sin `noindex`, con fecha de la última publicación) y **`/robots.txt`** por entorno. Se borró `public/robots.txt`.
- **Redirecciones:** tabla, middleware, seeder y `/admin/redirects` (solo admin), con validación de ciclos, duplicados, rutas del sistema y páginas en línea. Conservan los `utm_*`.
- **Cambio de slug:** al publicar se crea la 301 desde la URL anterior.
- **Caché del HTML** y **GA4/GTM** solo en producción.
- `deploy.yml` limpia la caché en cada deploy: el HTML guardado apunta a los assets anteriores.

### Decisiones
- `PestControl` (ADR-0006) no es un tipo de schema.org: se usa `HomeAndConstructionBusiness`. Anotado en el ADR.
- Publicar una página borra la redirección que saliera de su misma URL: si no, la página quedaría inaccesible.

### Verificado
- **118 tests** en verde y Pint OK; los 27 nuevos también contra un MySQL 8.4 desechable.
- En navegador, con base SQLite aparte y `APP_ENV=staging`: el admin crea una redirección pegando la URL completa, el panel rechaza la de una página en línea y `/old-page?utm_source=test` llega a `/contact` con el parámetro.

### No verificado
- Rich Results Test de Google.
- `deploy.yml` con el paso nuevo: no se ha ejecutado (no hay hosting).
- GA4/GTM con IDs reales.

### Notas de entorno
- Al traer esta rama: `docker compose exec app php artisan migrate` y `docker compose exec app php artisan db:seed --class=RedirectSeeder`.
- En una base ya sembrada, las páginas legales no reciben la meta description nueva (los seeders no pisan contenido). Son `noindex`.
- La suite completa tarda unos 40 s con un contenedor y un `TEST_TOKEN` por archivo de tests.

### Pendientes
- WP-05 ya está en `develop`. WP-13 está en curso en `claude/wp-13-editor-secciones`, que salió de antes de WP-05: al traer `develop` hay que resolver los archivos que tocan los dos y correr las migraciones.
- Confirmar el horario del sábado (cliente): ahora también sale en el JSON-LD.

### Prompt de continuación
> Estás en el repo `4-evergone` (Laravel 13 + Filament 5). Haz `git fetch`; lee `CLAUDE.md`, la última entrada de `docs/journal.md` y `docs/plans/roadmap.md`. WP-05 está en `develop`; crea tu rama desde ahí. WP-13 está en curso en `claude/wp-13-editor-secciones`. El siguiente sin empezar es **WP-06** (`docs/plans/wp-06-formularios-leads.md`, ADR-0004). Ojo en WP-06: el HTML público está en caché (`PageCache`), así que el formulario no puede llevar `@csrf` ni errores de sesión en la página.

---

## 2026-12-22 · Propuesta: editor de código por sección, secciones guardadas y sistema de diseño (Claude Code, desktop)

### Qué se hizo
- Solo documentos, sin código. Seis ADR en estado **Propuesto**: 0015 (CSS y JS por sección, live preview), 0016 (sistema de diseño en el panel), 0017 (secciones guardadas con versiones), 0018 (header y footer editables), 0019 (preview por sección en el editor) y 0020 (datos del negocio en el panel, usados como etiquetas).
- **Ajustes de Lamb el mismo día:** un solo editor con botones que enfocan (no pestañas; `Ctrl+A` selecciona todo); vistas Mobile/Tablet/Desktop; secciones guardadas con versiones y actualización por página; más capas de seguridad; patrones interactivos en el sistema de diseño más adelante. **WP-13 va primero** y luego staging, para que los diseñadores rehagan las páginas.
- Plan en `docs/plans/wp-13-17-editor-secciones-y-sistema-de-diseno.md` y filas 13 a 17 en el roadmap, sin fecha.

### Hallazgos
- Permitir JS cambia ADR-0003, 0010 y 0011. El riesgo principal es que `/preview/pages/{page}` corre en el mismo dominio que `/admin`: hay que aislarla **antes** de aceptar JS.
- `symfony/html-sanitizer` no acepta el comodín `data-*` (probado en el contenedor): se permiten por nombre.
- `blockPreviews()` de Filament imprime el HTML dentro del panel: no sirve si hay JS de borradores (ADR-0019).
- Hay páginas sembradas con teléfono, email y licencia escritos a mano (`PageSeeder`): cambiar el dato central no las cambia (ADR-0020).
- El CSS compilado usa `var(--color-…)`, así que los tokens se pueden cambiar sin compilar.

### No verificado
- Fuentes dentro del iframe aislado (CORS en `/build`): es la primera tarea de WP-13.
- No se corrieron tests ni Pint: no hubo cambios de código.

### Pendientes
- Lamb acepta o cambia ADR-0015 a 0020. Faltan fechas para WP-13 a WP-17.
- Desde que los diseñadores entren a staging, su base es contenido real: no se vuelve a sembrar y necesita backup.

### Prompt de continuación
> Estás en el repo `4-evergone` (Laravel 13 + Filament 5). Lee `CLAUDE.md`, la última entrada de `docs/journal.md` y `docs/plans/roadmap.md`. Si Lamb ya aceptó ADR-0015 y 0019, márcalos Aceptados, anota en ADR-0003, 0010 y 0011 qué reemplaza y empieza **WP-13** (`docs/plans/wp-13-17-editor-secciones-y-sistema-de-diseno.md`) por la prueba del iframe y la cabecera de la preview. Si no, sigue con **WP-05**: el contenido publicado se edita con `Page::saveContent()` y `publish()` (ADR-0014), y si cambia el slug al publicar conviene crear la redirección 301 desde `Page::publish()`.

---

## 2026-12-22 · WP-13 Editor de secciones con CSS, JS y preview (Claude Code, desktop, rama `claude/wp-13-editor-secciones`)

### Qué se hizo
- Lamb aceptó ADR-0015 a 0020.
- **Editor único** en el bloque HTML: se pega `<style>` + HTML + `<script>` de una vez. Los botones CSS · HTML · JS llevan a esa parte y atenúan el resto; `Ctrl+A` selecciona todo.
- **Preview por sección** en todos los bloques: Edit / Split / Preview, Mobile / Tablet / Desktop, Replay, *Preview all*. Muestra los errores de JS y avisa qué código se quitó.
- **CSS aislado** por sección (`selector` como en Elementor) y **JS** en su propia función con `section`. GSAP y ScrollTrigger se sirven desde nuestro dominio, solo donde se usan.
- **Seguridad:** el JS de un borrador solo corre aislado (iframe y `/preview/pages/{page}` con CSP `sandbox`); al publicar, el admin lee el JS nuevo o cambiado y marca que lo revisó; apagado general (`SECTION_JS_ENABLED`) y por sección.
- Brief de diseñadores v2, `AGENTS.md`, `architecture.md` y `deploy.md` al día.

### Decisiones
- El CSS se aísla anteponiendo la sección a cada selector, no con anidado nativo como proponía ADR-0015 (anotado en el ADR).
- El código se guarda como se pegó y se limpia al mostrarlo.

### Problemas encontrados y corregidos
- `rich_text` y `feature_grid` fallaban con datos vacíos; ahora se dibujan mientras se llenan.
- Un documento aislado no carga fuentes ni módulos sin CORS: `/preview/fonts.css` las lleva incrustadas.

### Verificado
- 134 tests en verde y Pint OK.
- En Chrome, con una base SQLite aparte: animación en vivo sin guardar, móvil, `100vh` sin crecer, dos copias de la misma sección, publicar con revisión. El JS del borrador no lee cookies, `localStorage` ni el panel, y su `fetch('/admin/users')` queda bloqueado.
- **Riesgo confirmado:** ya publicada, esa misma sección **sí** leyó `/admin/users` con la sesión del admin. Por eso la revisión al publicar no se quita, y el panel en su propio subdominio (WP-08) es obligatorio antes del go-live.
- **No verificado:** Firefox y Safari; el hosting de Hostinger.

### Notas de entorno
- `docker compose run --name X app …` hace que `docker compose exec app` pueda entrar en X. Con una copia de prueba encendida, usar `docker exec fourevergone-app-1 …`; si no, los tests corren contra la base de la copia.
- El contenedor `vite` en marcha monta otro worktree (`wp-01-docker-windows-e809bc`). Para npm: `MSYS_NO_PATHCONV=1 docker compose run --rm --no-deps vite npm …` desde esta carpeta.
- El navegador integrado de Claude no carga el CSS dentro de un iframe aislado; Chrome sí. Probar el preview en Chrome.

### Pendientes
- Pasar esta rama a `develop`. **WP-05 está hecho en otra rama sin unir** (`claude/wp-05-seo-cd89e3`, commit `20730ae`) y toca varios de los mismos archivos (`Page.php`, layout, rutas, roadmap, journal): habrá conflictos.
- Con la caché de páginas de WP-05, apagar el JS también exige `cache:clear` (en `docs/deploy.md`).

### Prompt de continuación
> Estás en el repo `4-evergone` (Laravel 13 + Filament 5). Haz `git fetch`; lee `CLAUDE.md`, la última entrada de `docs/journal.md` y `docs/plans/roadmap.md`. Confirma que WP-13 ya está en `develop` y si WP-05 (`claude/wp-05-seo-cd89e3`) se unió. Sigue con **WP-17** (`docs/plans/wp-13-17-editor-secciones-y-sistema-de-diseno.md`, ADR-0020): datos del negocio y etiquetas, antes de que entren los diseñadores. Las etiquetas tienen que funcionar también dentro del código de una sección (`App\Support\SectionCode`) y en su preview.

---

## 2026-12-22 · WP-13, ajustes tras la revisión de Lamb (Claude Code, desktop, misma rama)

### Qué se hizo (ADR-0021)
- **Barra fija** con título y dirección editables, estado, Layers, SEO, Preview, Save draft y Publish. Se fueron las pestañas, el cuadro de título/slug y los botones del final.
- **SEO** y **Layers** en paneles movibles. Layers lista las secciones: clic para ir, arrastrar o Alt + ↑ ↓ para mover.
- **Hero en HTML por defecto**, con *Simple fields* como opción. Los heroes ya guardados no cambian. El hero conserva su `<h1>`.
- Menos cuadros: uno por sección; las listas de adentro (FAQ, tarjetas) se separan con una línea.

### Verificado
- Tests y Pint en verde. En Chrome, con una base SQLite aparte: el hero real de Lamb en el preview y en el sitio, mover paneles y capas, error de SEO con el panel cerrado, tema claro y página nueva. En el navegador integrado: 375 y 1024 px.
- **No verificado:** Firefox y Safari.

### Hallazgos
- Los heroes de Squarespace traen la imagen desde `images.squarespace-cdn.com`: se quita y el editor avisa. Hay que subirlas a Media library (ese sitio se apaga en febrero). También piden Quasimoda y Raleway, que el sitio no carga: se ven con la fuente de reserva.
- Para una copia de prueba, `php artisan serve` no pasa las variables `-e` a la web; `php -S` sí.

### Pendientes
- Decidir si se cargan Quasimoda (requiere licencia) y Raleway, o si los diseños pasan a DM Serif Display y DM Sans.
- Unir la rama a `develop`. El prompt de continuación de la entrada anterior sigue vigente (WP-17).

---

## 2026-12-23 · Secciones de producción al formato del brief (Claude Code, desktop, rama `claude/wp-13-editor-secciones`)

### Qué se hizo
- Nueva carpeta `docs/designers/sections/`: secciones reales del sitio en Squarespace pasadas al brief v2, listas para pegar en un bloque HTML. Primera: `protection-plans.html` (texto fijo + imágenes que pasan; la línea de "Protection plans" cambia con la imagen visible).
- `DesignerSectionsTest`: cada archivo de la carpeta pasa por `SectionCode::parse()` sin avisos, sin `<h1>` y solo con clases `fe-*` del brief.
- Enlaces a la carpeta desde `AGENTS.md` y el brief.

### Cómo se convierte una sección de Squarespace
- Se quitan los ajustes para Squarespace (`section.page-section:has(...)`, `100vw`, `#header`) y las fuentes y colores propios: se usan las clases `fe-*`, los tokens `var(--color-…)` y `selector`.
- El header del sitio es `[data-site-header]` (sticky, 4.5rem): el JS puede leer su alto, nunca cambiarlo.
- Lo que la sección oculta se oculta bajo una clase que pone el propio script (`is-ready`), así el contenido se ve si el script falla.
- Las imágenes del CDN de Squarespace no se muestran: quedan como `/storage/media/CAMBIAR-N.jpg` hasta subirlas a Media library.

### Verificado
- 143 tests en verde y Pint OK. JS revisado con `node --check`.
- **No verificado:** la sección en un navegador (sticky, cambio de línea, barra fija en móvil).

### Pendientes
- Subir las imágenes de `protection-plans` a Media library y cambiar los `src`.
- El copy de `protection-plans` habla de casas (B2C); la regla 4 pide B2B. Lamb decide si se reescribe.
- Lamb irá mandando más secciones de producción para convertir.

### Prompt de continuación
> Estás en el repo `4-evergone` (Laravel 13 + Filament 5). Lee `CLAUDE.md`, la última entrada de `docs/journal.md` y `docs/plans/roadmap.md`. Si Lamb manda HTML de una sección de producción, conviértela al brief (`docs/designers/brief.md`) siguiendo `docs/designers/sections/protection-plans.html` como ejemplo, guárdala en `docs/designers/sections/`, súmala al índice del README y corre `DesignerSectionsTest`. Si no, sigue con el prompt de la entrada anterior (WP-13 a `develop`, luego WP-17).

---

## 2026-12-23 (2) · WP-13 pasa a `develop` (Claude Code, desktop)

- Unión local de `claude/wp-13-editor-secciones` sobre WP-05, sin subir a GitHub. Conflictos en `routes/web.php`, `PageForm.php` y este archivo.
- **Cruce corregido:** la descripción y la imagen social de WP-05 salen de los campos del hero. Un hero en HTML no los usa, aunque conserve campos viejos; en ese caso se escriben en el panel SEO.
- **Otro cruce corregido:** la caché de páginas de WP-05 seguía sirviendo el JS después de `SECTION_JS_ENABLED=false`. Ahora el interruptor es parte de la clave y ya no hace falta `cache:clear`.
- **Pendiente:** `claude/wp-08-hostinger` (`759eedc`) sigue sin unir.
- Las secciones nuevas de producción se convierten como dice la entrada anterior; después sigue WP-17.

---

## 2026-12-23 · WP-08 (parte 2): deploy adaptado a `public_html` compartido (Claude Code, desktop, worktree `wp-08-hostinger`)

### Qué se hizo
- Se revisaron `skLuan/thelamb.studio-web` y `skLuan/PersonalLaravelWepPage`, que ya despliegan en Hostinger. El primero ya resolvía staging dentro de `public_html`; se adaptó su script.
- **ADR-0022** y `scripts/hostinger/link-docroot.sh`: el código va fuera de `public_html` y el deploy enlaza `public/` dentro. Vale para `public_html/4-evergone` hoy y para `public_html` + `public_html/staging` en el plan del cliente.
- `deploy.yml`: variables `DOCROOT` y `DOCROOT_KEEP`; revisa rutas, clave SSH, `APP_KEY`, `APP_DEBUG` y PHP 8.4 antes de tocar el sitio; vacía la caché de páginas (WP-05), que si no apuntaría a los assets anteriores.
- `trustHosts` en `bootstrap/app.php`: staging solo responde en su dominio.
- Cola programada en `routes/console.php`.

### Hallazgos
- `4-evergone.luane.online` ya existe y muestra "Próximamente". **El deploy de `luane.online` borraría esa carpeta** (`rsync --delete`; reproducido en un contenedor). Falta el `--exclude` en ese repo.
- Los dos últimos deploys de `luane.online` (21 dic) fallaron: GitHub no pudo conectar al SSH del servidor. Causa sin confirmar.

### Verificado
- Deploy simulado dos veces con la misma estructura de carpetas: páginas en 200, robots bloqueado, 400 desde el dominio principal.
- Tests y Pint en verde, `actionlint` sin avisos.

### No verificado
- Nada se ha ejecutado contra el servidor real. Tampoco el cron ni `queue:work` en segundo plano en Hostinger.

### Prompt de continuación
> Usa el prompt de WP-08 en `docs/plans/next-session.md`. Antes del primer deploy: mergear skLuan/PersonalLaravelWepPage#17 (agrega `4-evergone` a `HOSTED_SITES`, para que el deploy de `luane.online` no borre la carpeta) y confirmar que GitHub llega al SSH de Hostinger.

---

## 2026-12-23 · WP-08 (parte 3): runner del deploy (Claude Code, desktop, worktree `wp-08-hostinger`)

### Qué se hizo
- Causa de los fallos de SSH: Hostinger bloquea los runners de GitHub que caen en AWS (diagnosticado en `PersonalLaravelWepPage`, rama `claude/deploy-error-efef8a`).
- `deploy.yml` pasa a dos jobs: `build` (`ubuntu-latest`) empaqueta y `deploy` (`ubuntu-slim`, Azure) publica. Antes de tocar el sitio se comprueba que el build esté completo y que haya conexión SSH.
- Skill personal `hostinger-laravel-deploy` (fuera del repo) con esta técnica para otros clientes.

### Verificado
- Los pasos reales del workflow, simulados en un contenedor con carpetas separadas para cada job: dos deploys seguidos y páginas en 200. El artefacto no lleva `.env`.

### No verificado
- El workflow en GitHub y contra el servidor real.

### Pendientes
- `4-evergone.luane.online` responde 404 desde hoy: el deploy de `luane.online` de las 12:49 probablemente borró la carpeta. Mergear skLuan/PersonalLaravelWepPage#17 y después recrearla en hPanel.

### Prompt de continuación
> Usa el prompt de WP-08 en `docs/plans/next-session.md`. Antes del primer deploy: mergear skLuan/PersonalLaravelWepPage#17, comprobar que existe `public_html/4-evergone` y seguir los pasos de Hostinger en `docs/deploy.md`.

---

## 2026-12-23 (3) · WP-08 pasa a `develop` (Claude Code, desktop)

- Unión local de `claude/wp-08-hostinger` sobre WP-13, sin subir a GitHub. Único conflicto: este archivo; se conservaron las entradas de ambos lados.
- **Verificado sobre la versión unida:** assets compilados desde cero, 181 tests, Pint y `actionlint`.
- **Pendiente:** publicar `develop` en GitHub y lo que falta de WP-08 (entrada anterior: PR en `luane.online`, carpeta en hPanel, secrets y email).

### Prompt de continuación
> Todo lo hecho está en `develop`: crea tu rama desde ahí. Para el primer deploy a staging, sigue el prompt de WP-08 en `docs/plans/next-session.md`. En desarrollo, sigue **WP-17**.
