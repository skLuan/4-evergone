# ADR-0003: Bloques HTML para diseñadores: reglas, saneamiento y roles

- **Estado:** Aceptado (saneamiento hecho en WP-03, ver ADR-0011; faltan los roles, WP-04)
- **Fecha:** 2026-12-16
- **Decide:** Lamb
- **Cambiado por ADR-0015:** el punto 2 ("nada de `<script>` ni `<style>`") ya no aplica al bloque `html`.

## Contexto

- Los diseñadores van a pegar HTML producido por agentes de IA. Ese HTML suele traer `<style>` propio, Tailwind por CDN, fuentes externas, `<script>` y atributos `on*`.
- Eso rompe la coherencia visual, la velocidad y abre riesgo de XSS en un sitio que captura leads.
- Tailwind compila solo las clases que encuentra en el código. Las clases que vienen en contenido de la base de datos **no** entran en el build.

## Decisión

1. **Librería de clases del sitio.** Los diseñadores (y sus agentes) solo usan clases documentadas en `docs/designers/brief.md`: componentes `fe-*` definidos en `resources/css/app.css` y un set limitado de utilidades declaradas con `@source inline(...)` para que siempre se compilen.
2. **Saneamiento al guardar** el bloque `html` (WP-03): se eliminan `<script>`, `<style>`, `<link>`, atributos `on*`, `javascript:` en URLs e `<iframe>` fuera de una lista permitida (YouTube, Vimeo, Google Maps). Si se necesita un script, se pide un bloque específico al equipo de desarrollo.
3. **Imágenes por la biblioteca de medios** (subidas a `storage`), nunca enlazadas desde URLs externas.
4. **Roles** (WP-04): `admin` (todo), `designer` (crea y edita páginas, guarda borradores, no publica, no toca usuarios ni configuración). Publicar requiere `admin`.
5. **SEO fuera del HTML**: título, meta, OG y schema son campos de la página, no del bloque. Una sola `<h1>` por página.

## Alternativas consideradas

| Opción | A favor | En contra |
|---|---|---|
| HTML libre sin reglas | Máxima libertad | Sitio inconsistente, lento e inseguro |
| Solo bloques estructurados | Control total | Quita la independencia que buscan los diseñadores |
| **HTML con reglas + bloques estructurados (elegida)** | Independencia con límites | Hay que mantener la librería de clases y el brief |

## Consecuencias

- El brief para agentes es parte del producto: si una clase no está documentada, no existe.
- Revisar si: el saneamiento rompe casos legítimos con frecuencia, o si el pipeline Figma → deploy reemplaza el pegado manual.
