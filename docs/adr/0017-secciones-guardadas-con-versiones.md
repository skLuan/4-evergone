# ADR-0017: Secciones guardadas con versiones y actualización página por página

- **Estado:** Aceptado · pendiente de implementar (WP-14)
- **Fecha:** 2026-12-22 (ajustado el mismo día con los comentarios de Lamb)
- **Decide:** Lamb

## Contexto

- Se quieren guardar secciones completas y reutilizarlas en otras páginas.
- Editar una guardada no debe cambiar lo ya publicado, pero sí debe ser fácil llevar la mejora a las páginas que se elijan.
- Una página es una lista de bloques `{ type, data }` (ADR-0002) y todo cambio publicado pasa por un admin (ADR-0014).

## Decisión

**La página guarda una copia y recuerda de qué sección y versión salió. Actualizar es siempre una decisión: desde la página o desde la sección guardada.**

### Datos
- `saved_sections`: `name`, `category`, `description`, `created_by`, versión actual.
- `saved_section_versions`: número, `block` JSON (un bloque `{ type, data }`), autor, nota del cambio, fecha. No se editan: guardar cambios crea la siguiente.
- El bloque en la página lleva `source: { id, version }` dentro de `data`. Una sección guardada es **un** bloque, de cualquier tipo.

### Actualizar desde la página
- El bloque muestra "Saved section · v2" y, si hay una más nueva, **Update to v3**, con preview de antes y después.
- **Unlink** corta la relación y deja el bloque como propio de la página.

### Actualizar desde la sección guardada
- **Used in** lista las páginas donde está, con su versión:

  | | Página | Versión | Estado |
  |---|---|---|---|
  | ☑ | Home | v2 | Lista para actualizar |
  | ☑ | About Us | v1 | Lista para actualizar |
  | ☐ | Pest Control | v2 | Modificada en la página |
  | — | Contact | v3 | Al día |

- Botón **Update selected**. Las modificadas a mano empiezan sin marcar, porque actualizarlas pisa esos cambios.

### Qué se reemplaza
- **Everything**: el bloque completo.
- **Styles and script only** (solo bloque `html`): cambia `<style>` y `<script>` y **conserva el HTML de la página**. Es la opción inicial si el HTML fue modificado: lo normal es que cada página tenga sus propios textos. Avisa que, si la versión nueva cambió la estructura del HTML, hay que revisar el resultado.

### Publicación
- Actualizar deja el cambio en el **borrador** de cada página. Nada cambia en público hasta que un admin publica.
- El admin tiene además **Update and publish**, solo para páginas sin otros cambios pendientes: así no publica por accidente el trabajo a medias de otra persona.
- El paso queda en el historial de cada página y se puede deshacer ahí.

### Permisos
- Ambos roles crean, usan y actualizan borradores. El diseñador edita y borra las suyas; el admin, todas.
- Borrar una sección guardada no toca las páginas: quedan con su copia, sin relación.

## Alternativas consideradas

| Opción | Complejidad | A favor | En contra |
|---|---|---|---|
| Copia sin relación | Baja | Muy simple | Corregir algo repetido se hace a mano en cada página |
| Enlace en vivo | Alta | Se edita una vez | Cambia páginas publicadas sin revisión |
| **Copia con versión y actualización elegida (elegida)** | Media | Lo publicado no se mueve solo y mejorar todas toma un clic | Hay que rastrear origen y cambios locales |

## Consecuencias

- El sitio público no depende de `saved_sections`: la página tiene todo lo que necesita.
- "Modificada en la página" se calcula comparando el bloque con la versión de la que salió.
- "Used in" mira `blocks` y `draft`: la versión publicada y la del borrador pueden ser distintas, y se muestran ambas.
- Duplicar un bloque conserva su origen; una página puede tener dos copias y cada una se actualiza por separado.
- Si cambian los campos de un bloque, las versiones guardadas necesitan la misma migración que las páginas.
- La búsqueda de imágenes en uso (ADR-0012, ADR-0014) debe mirar también las versiones guardadas.
- Revisar si se necesita guardar grupos de varias secciones o páginas completas.
