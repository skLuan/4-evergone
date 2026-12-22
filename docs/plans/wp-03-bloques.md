# WP-03: Librería de bloques + saneamiento del bloque HTML

## Objetivo
Cubrir las secciones que se repiten en el sitio actual con bloques estructurados, y hacer seguro el bloque HTML.

## Antes de los bloques con imagen: biblioteca de medios (ADR-0012)
- Modelo `Media` + migración, `MediaResource` (subir, `alt` obligatorio, "Copiar URL"), job de variantes WebP 640/1024/1600 con `intervention/image` (GD), componente `<x-media :id>` con `srcset`.
- Si no cabe en la misma sesión que el saneamiento y los bloques, se parte en WP-03a (medios) y WP-03b (bloques).

## Bloques a agregar (además de `hero`, `html`, `rich_text`, `cta` del bootstrap)
| Tipo | Dónde se usa en producción |
|---|---|
| `stats` | Hero de home, About, HOA ("15+ years", "200+ properties", "4.7 Google") |
| `steps` | "How our pest control service works", proceso de lawn |
| `feature_grid` | Servicios, "Who we serve", reportes |
| `faq` | Home, pest control, lawn (genera `FAQPage` JSON-LD en WP-05) |
| `testimonials` | Home, lawn, HOA, About |
| `comparison` | "A program repeats, a diagnosis responds" (home) |
| `case_study` | Regent Square (Day 1 → Month 18) |
| `before_after` | Transformaciones de lawn |
| `service_area` | Lista de ciudades de Palm Beach County |
| `video` | Video embebido de lawn-service |
| `form` | Inserta el formulario de assessment o careers (WP-06) |

## Saneamiento del bloque `html` (ADR-0003, ADR-0011)
- Implementar `App\Support\HtmlSanitizer` con `symfony/html-sanitizer` y **config propia** (no la de Filament, que permite `style`) con lista permitida de elementos, atributos (`class`, `href`, `src`, `alt`, `width`, `height`, `loading`, `id`, `aria-*`, `title`, `target`, `rel`) e iframes de YouTube/Vimeo/Google Maps.
- Sanear al guardar (mutator o `dehydrateStateUsing` del campo) **y** al renderizar (defensa en profundidad).
- Tests: `<script>`, `onclick`, `javascript:` y `<style>` se eliminan; las clases `fe-*` se conservan.

## Archivos
`app/Filament/Blocks/*`, `app/Filament/Blocks/BlockRegistry.php`, `resources/views/blocks/*`, `app/Support/HtmlSanitizer.php`, `tests/Feature/*`.

## Criterios de aceptación
- [x] Cada bloque tiene formulario en Filament, vista Blade y un test que lo renderiza (`BlocksTest`, que además falla si un bloque del registro no tiene muestra). Excepción: `form` pasa a WP-06.
- [x] Ningún bloque genera `<h1>` salvo `hero`.
- [x] Tests de saneamiento en verde (`HtmlSanitizerTest`, también al guardar desde el admin).
- [x] Biblioteca de medios con variantes WebP y bloqueo de borrado si una página la usa (`MediaLibraryTest`).
