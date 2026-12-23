# ADR-0011: Saneamiento del bloque HTML con `symfony/html-sanitizer`

- **Estado:** Propuesto · implementado en WP-03 (`app/Support/HtmlSanitizer.php`)
- **Fecha:** 2026-12-17
- **Decide:** Lamb
- **Cambiado por ADR-0015:** el bloque `html` permite más etiquetas y se limpia al mostrarlo, no al guardar. `rich_text` sigue igual.

## Contexto

- ADR-0003 decidió que el bloque `html` se sanea, pero no con qué ni dónde. Hoy (`resources/views/blocks/html.blade.php`) se imprime sin filtrar: solo usuarios de confianza pueden entrar al admin hasta que esto exista.
- El HTML lo producen agentes de IA: trae `<script>`, `<style>`, `style=""`, `on*`, `<link>` a fuentes y Tailwind por CDN.
- En WP-04 entra el rol `designer`, que no es de total confianza: el saneamiento tiene que estar antes de dar ese acceso.
- El sitio captura leads; un XSS en una página pública puede robar o falsear formularios.

## Decisión

1. Usar **`symfony/html-sanitizer`** detrás de una clase propia `App\Support\HtmlSanitizer` (una sola configuración para todo el proyecto). La clase construye **su propio** `HtmlSanitizerConfig`: no se resuelve `HtmlSanitizerInterface` del contenedor, porque Filament lo registra con una configuración pensada para su RichEditor que **permite `style`** en todo elemento (`vendor/filament/support/src/SupportServiceProvider.php`).
2. **Lista permitida, no lista negra.** Base `allowSafeElements()` más:
   - elementos: los de `docs/designers/brief.md` (`section`, `article`, `div`, `span`, `h2`–`h4`, `p`, `ul`, `ol`, `li`, `a`, `img`, `figure`, `figcaption`, `blockquote`, `table` y familia, `strong`, `em`, `br`, `hr`, `details`, `summary`, `iframe`). `h1` se convierte en `h2` (regla de una sola `<h1>`).
   - atributos: `class`, `id`, `href`, `src`, `alt`, `width`, `height`, `loading`, `title`, `target`, `rel`, `aria-*`, `role`, `allowfullscreen`.
   - esquemas de URL: `https`, `http`, `mailto`, `tel` y rutas relativas. `javascript:` y `data:` fuera.
   - `iframe` solo con `src` de `www.youtube.com`, `www.youtube-nocookie.com`, `player.vimeo.com` y `www.google.com/maps`.
   - se eliminan siempre `script`, `style`, `link`, `meta`, `object`, `embed`, `form`, `input` y el atributo `style`.
   - imágenes absolutas solo del propio dominio (o de los hosts de embeds): una imagen enlazada desde el CDN de Squarespace u otro sitio se elimina. Las de la biblioteca usan URL relativa (ADR-0012).
   - el saneador de Symfony quita el tipo `opener` de `rel` y convierte targets con nombre en `_blank`; los navegadores ya aplican `noopener` a `_blank`, así que no se fuerza `rel`.
   - `svg`, `math`, `template` y `noscript` se eliminan; los atributos `x-*`, `@*` y `data-*` no están en la lista, así que tampoco pasan (ADR-0010).
3. **Dos puntos de saneamiento** (defensa en profundidad):
   - al guardar: `dehydrateStateUsing` del `CodeEditor` del bloque `html`, para que la base guarde lo que se va a mostrar y el diseñador vea en el editor lo que se eliminó;
   - al renderizar: la vista del bloque pasa por el mismo saneador, por si entra HTML por seeders, importaciones (WP-09) o SQL directo.
4. Las clases **no** se filtran contra la lista `fe-*`: una clase desconocida no tiene estilo y no es un riesgo.
5. Nota: el saneador codifica algunos caracteres de las URLs (`tel:+1…` sale como `tel:&#43;1…`); el navegador los interpreta igual.
6. Tests en `tests/Feature/HtmlSanitizerTest.php`: `<script>`, `onclick`, `javascript:`, `<style>`, `style=""`, iframes de hosts no permitidos y `<h1>` se eliminan o convierten; las clases `fe-*` y los enlaces `tel:` se conservan.

## Alternativas consideradas

| Opción | A favor | En contra |
|---|---|---|
| `ezyang/htmlpurifier` | Muy probado | Sin mantenimiento activo de features; no conoce HTML5 (`section`, `figure`, `details`) sin configuración extra; más lento |
| `strip_tags` + regex | Sin dependencias | Inseguro: no maneja atributos ni URLs; fácil de saltar |
| Sanear solo en el navegador (DOMPurify en el admin) | Feedback inmediato | Se salta con una petición directa; no protege importaciones |
| **`symfony/html-sanitizer` (elegida)** | Mantenido por Symfony; ya está instalado como dependencia de Filament 5; HTML5; API de lista permitida clara | Hay que mantener la configuración sincronizada con el brief; conviene declararlo en `composer.json` para no depender de que Filament lo siga requiriendo |

## Consecuencias

- Antes de WP-04 (rol `designer`) WP-03 tiene que cerrar el saneamiento.
- Cambiar el brief de diseñadores (`docs/designers/brief.md`) puede exigir cambiar la lista permitida, y al revés: van en el mismo commit.
- El HTML ya guardado se re-sanea al mostrarse; si se endurece la lista, no hace falta migrar contenido.
- Revisar si se necesita permitir un embed nuevo (por ejemplo, un widget de reseñas): se agrega el host a la lista con un test, nunca `<script>`.
