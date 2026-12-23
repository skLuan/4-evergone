# Secciones de ejemplo (bloque HTML)

Secciones reales del sitio pasadas al formato del [brief de diseñadores](../brief.md): `<style>` con `selector`, HTML con clases `fe-*` y `<script>` con `section`. Sirven de referencia para diseñadores y sus agentes, y se pegan tal cual en un bloque "HTML" de `/admin`.

Esta carpeta es **referencia**, no contenido: lo que se publica vive en la base de datos (regla 5 de `AGENTS.md`). Cambiar un archivo de aquí no cambia ninguna página.

## Reglas
- Un archivo `.html` por sección, con nombre en inglés y en kebab-case.
- Las imágenes llevan una ruta de ejemplo `/storage/media/CAMBIAR-N.jpg`: antes de publicar se suben a Media library y se cambia cada `src` por su "URL for HTML blocks".
- `DesignerSectionsTest` comprueba que cada archivo pasa por `SectionCode::parse()` sin avisos y que solo usa clases `fe-*` del brief.

## Índice
| Archivo | Origen | Qué hace |
|---|---|---|
| `protection-plans.html` | Sitio en Squarespace (producción) | Texto fijo a la izquierda e imágenes que pasan a la derecha; la línea de "Protection plans" cambia según la imagen visible. En móvil esa línea queda como barra fija bajo el header. Copy pensado para casas: falta la versión B2B. |
