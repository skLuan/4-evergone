# AGENTS.md: 4-evergone.com

Instrucciones para cualquier agente de código (Claude Code, Codex, Cursor…) que trabaje en este repo. Léelo completo antes de tocar código.

## Qué es este proyecto
Sitio web de **4-Evergone** (control de plagas y cuidado de césped B2B para HOAs, condominios y propiedades comerciales en West Palm Beach / Palm Beach County, Florida). Reemplaza el sitio actual en Squarespace. Lo construye **The Lamb Studio**.

- **Stack:** Laravel 13 · Filament 5 (panel en `/admin`) · Blade · Tailwind CSS 4 + Vite · MySQL (local y Hostinger) · SQLite en memoria para tests.
- **Fechas:** go-live 30 ene 2027; el plan de Squarespace se renueva el 9 feb 2027 (límite duro).
- **Decisiones:** `docs/adr/` (léelas antes de proponer cambios de arquitectura). Diseño del sistema: `docs/architecture.md`.
- **Plan de trabajo:** `docs/plans/roadmap.md` + un archivo por paquete de trabajo (`wp-XX-*.md`).
- **Bitácora:** `docs/journal.md`.
- **Deploy:** `docs/deploy.md` (staging, producción y rollback).

## Idiomas
- Documentación, comentarios de arquitectura y commits: **español**.
- Código, nombres, contenido del sitio y textos del admin: **inglés** (el cliente y su público están en EE. UU.).

## Cómo correr el proyecto (Docker, ver ADR-0007)
Las laptops del equipo no tienen PHP. Todo comando PHP va dentro del contenedor `app`:

```bash
docker compose up -d --build                     # app :8000, mysql :3307, mailpit :8025 (puertos en .env)
docker compose logs -f app                       # 1er arranque: composer install + key:generate automáticos
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan test
docker compose exec app vendor/bin/pint          # formato (obligatorio antes de commit)
docker compose run --rm vite npm run build       # assets de producción
docker compose --profile frontend up -d vite     # Vite dev server con HMR (:5173)
```

`vendor/` y `node_modules/` viven en volúmenes de Docker (ADR-0008): no existen en la carpeta de Windows. Para leer un paquete usa `docker compose exec app …` (grep, cat) dentro del contenedor.

Si el agente corre en un entorno con PHP 8.4 y Composer nativos (por ejemplo, una sesión en la nube), puede ejecutar los mismos comandos sin `docker compose exec app`.

## Mapa del código
| Ruta | Qué hay |
|---|---|
| `app/Models/Page.php` | Página: `slug`, `status`, `blocks` (JSON), campos SEO |
| `app/Policies/` | Qué puede hacer cada rol (admin / designer) |
| `app/Filament/Blocks/` | Un archivo por tipo de bloque + `BlockRegistry` + `BlockFields` (encabezado, fondo e imagen comunes) |
| `app/Support/HtmlSanitizer.php` | Saneador de `rich_text` y del HTML de las secciones (ADR-0011) |
| `app/Support/SectionCode.php`, `SectionCss.php`, `ScriptReview.php` | Bloque HTML: separa y limpia CSS/HTML/JS, aísla el CSS, revisión del JS al publicar (ADR-0015) |
| `app/Filament/Components/`, `resources/js/admin/`, `resources/css/admin.css` | Editor de páginas del panel: barra fija y paneles SEO/Layers (`PageEditor`, ADR-0021), editor de código y preview por sección (ADR-0019) |
| `config/sections.php` | Apagado del JS de secciones y librerías permitidas (GSAP) |
| `app/Models/Media.php`, `app/Filament/Resources/Media/` | Biblioteca de medios; variantes WebP en `app/Jobs/GenerateMediaVariants.php`; `<x-media :id>` (ADR-0012) |
| `app/Filament/Resources/Pages/` | Recurso de Filament (formulario en `Schemas/PageForm.php`, tabla en `Tables/PagesTable.php`) |
| `app/Http/Controllers/PageController.php` | Renderiza páginas publicadas |
| `app/Models/Redirect.php`, `app/Http/Middleware/HandleRedirects.php` | Redirecciones 301/302 administrables en `/admin/redirects` (solo admin) |
| `app/Support/StructuredData.php`, `resources/views/partials/seo.blade.php` | JSON-LD y etiquetas del `<head>` por página (ADR-0006) |
| `app/Http/Controllers/SeoController.php` | `/sitemap.xml` y `/robots.txt` (no crear `public/robots.txt`: taparía la ruta) |
| `app/Support/PageCache.php` | Caché del HTML público. Las vistas públicas no pueden llevar `@csrf` ni datos de sesión |
| `routes/web.php` | Ruta catch-all `/{slug}` **al final**; rutas nuevas van antes |
| `resources/views/components/layouts/site.blade.php` | Layout público (`<x-layouts.site>`) |
| `resources/views/partials/` | Header y footer del tema (no editables desde el admin) |
| `resources/views/blocks/<type>.blade.php` | Vista de cada bloque; recibe `$data` |
| `resources/css/app.css` | Tokens de marca + librería `fe-*` para diseñadores |
| `config/site.php` | Teléfono, dirección, horario, navegación, footer, redes |
| `database/seeders/PageSeeder.php` | Páginas mínimas (borrador parafraseado de producción) |
| `docs/designers/brief.md` | Reglas del bloque HTML para diseñadores y sus agentes (contrato de `fe-*`, lo vigila `DesignerBriefTest`) |
| `docs/designers/sections/` | Secciones reales en formato del brief, listas para pegar (las valida `DesignerSectionsTest`) |
| `resources/views/styleguide.blade.php` | `/_styleguide`: todas las clases `fe-*` renderizadas (404 en producción) |
| `scripts/hostinger/link-docroot.sh` | Enlaza `public/` dentro de `public_html` en cada deploy (ADR-0022) |
| `resources/js/app.js` | JS público nativo: menú móvil y dropdown (ADR-0010, sin Alpine) |

## Reglas del proyecto (no negociables)
1. **Teléfono oficial:** `(954) 514-7295` / `tel:+19545147295`. Siempre desde `config('site.phone')`, nunca escrito a mano en vistas.
2. **Una sola `<h1>` por página.** La pone el bloque `hero` (de sus campos o de su código HTML, ADR-0021); si la página no tiene hero, la pone `pages/show.blade.php` con el título. Ningún otro bloque emite `<h1>`.
3. **Títulos sin la marca repetida:** usa `Page::documentTitle()`.
4. **Audiencia B2B** (juntas de HOA, property managers, CAMs, facilities) y foco geográfico **West Palm Beach / Palm Beach County**. No agregar ciudades de Broward.
5. **Contenido en base de datos, código en Git.** Nunca escribas migraciones o deploys que sobrescriban contenido existente. Los seeders usan `firstOrCreate`.
   En el panel, guardar una página nunca cambia el sitio público: usa `Page::saveContent()` y `Page::publish()`, no `update()` (ADR-0014).
6. **Leads primero a la base**, después email/FieldRoutes por cola (ADR-0004). Nunca llamar APIs externas dentro del request del formulario.
7. **Bloques nuevos:** clase en `app/Filament/Blocks/` con `TYPE` y `make()`, vista en `resources/views/blocks/`, registro en `BlockRegistry::BLOCKS` y un test que lo renderice.
   Su vista tiene que dibujarse también con datos vacíos: el preview la usa mientras se escribe.
   El código de los bloques `html` y `hero` se guarda como se pegó: solo se imprime a través de `SectionCode`. El JS de un borrador nunca corre en el dominio del panel (iframe o CSP `sandbox` **sin** `allow-same-origin`).
8. **Clases para diseñadores:** si agregas o cambias una clase `fe-*`, actualiza `docs/designers/brief.md` en el mismo commit.
9. **Tests y Pint en verde** antes de dar una tarea por terminada.
10. **Secretos** solo en `.env` / GitHub Secrets. Nunca en el repo ni en el journal.
11. **Decisiones de arquitectura nuevas** → ADR nuevo en `docs/adr/` (usa `0000-template.md`). Si cambias una decisión, marca el ADR anterior como reemplazado.

## Ramas, CI y deploy (ADR-0009, ADR-0013)
- **Todo sale de `develop` y vuelve a `develop`.** Los PRs de trabajo apuntan a `develop`, **nunca a `staging` ni a `main`**.
- `staging` solo recibe `develop`. Cada push a `staging` despliega a staging, sin tests.
- `main` solo recibe el PR de release `staging` → `main`. Es lo único que corre los tests en GitHub Actions (cuesta dinero); el CI falla si el PR viene de otra rama.
- Producción se publica con un **tag `vX.Y.Z` sobre `main`**, después del merge. El merge no publica. Los agentes no crean ni suben tags `v*` sin que el usuario lo pida.
- Los tests y Pint **se corren en local (Docker) antes de cada push**; el CI no es la red de seguridad del día a día.
- Procedimiento completo, rollback y configuración: `docs/deploy.md`.

## Al terminar cada sesión
1. Agrega una entrada al **final** de `docs/journal.md` (fecha, qué se hizo, decisiones, pendientes, problemas).
2. Actualiza el estado en `docs/plans/roadmap.md` y las casillas del WP correspondiente.
3. Commit con mensaje en español: `WP-XX: resumen`.

## Filament 5: notas rápidas
- Formularios en `Filament\Schemas\Schema`; layout (`Section`, `Tabs`, `Grid`) en `Filament\Schemas\Components`; campos en `Filament\Forms\Components`.
- Acciones de tabla: `recordActions()` y `toolbarActions()` con clases de `Filament\Actions`.
- `Set`/`Get` en `Filament\Schemas\Components\Utilities`.
- Ante la duda, revisa `vendor/filament/*/src` (dentro del contenedor: `docker compose exec app grep -rn … vendor/filament`) en vez de suponer la API de versiones anteriores.
