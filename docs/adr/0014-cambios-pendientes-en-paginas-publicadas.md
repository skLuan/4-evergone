# ADR-0014: Los cambios a una página publicada quedan pendientes hasta que un admin publica

- **Estado:** Propuesto · implementado en WP-04
- **Fecha:** 2026-12-22
- **Decide:** Lamb

## Contexto

- WP-04 pide que los diseñadores "solo puedan guardar `draft`" y que publicar sea de admin (ADR-0003).
- `pages` tiene una sola copia del contenido (ADR-0002). Si un diseñador guardara como `draft` una página publicada, la sacaría del aire; si guardara sin cambiar el estado, publicaría sin revisión.
- Las 10 páginas ya nacen publicadas: editar una página en línea es el caso normal, no la excepción.

## Decisión

**Guardar nunca cambia el sitio público; publicar es una acción aparte, solo de admin.**

1. Columna `pages.draft` (JSON, nullable) con el contenido editado de una página publicada. Las columnas de siempre siguen siendo lo que ve el público. En una página sin publicar se escribe directo en las columnas.
2. El editor abre siempre lo más reciente (el borrador pendiente si existe). Acciones: *Save draft* y *Discard changes* (ambos roles), *Publish* y *Unpublish* (admin). Ya no hay campo de estado en el formulario.
3. `page_versions` guarda el contenido completo con autor y evento cada vez que cambia. Restaurar una versión la trae como borrador, nunca directo al sitio.
4. La vista previa usa una URL firmada (relativa, 30 min) que muestra el borrador o una versión anterior.
5. El panel usa `Page::saveContent()`, `publish()`, `unpublish()`, `discardChanges()` y `restoreVersion()`, no `update()`.

## Alternativas consideradas

| Opción | A favor | En contra |
|---|---|---|
| Guardar cambia el estado a `draft` | Sin columnas nuevas | Cada edición saca la página del aire |
| Diseñadores no editan páginas publicadas | Muy simple | No pueden trabajar: casi todo está publicado |
| Publicar apunta a una fila de `page_versions` | Una sola fuente de contenido | Cada visita necesita un join; cambia ADR-0002 |
| **Columna `draft` (elegida)** | La ruta pública no cambia; pocas piezas | Un solo borrador por página: dos personas editando a la vez se pisan (el historial permite recuperar) |

## Consecuencias

- Un admin también necesita dos pasos (editar y publicar); *Publish* guarda y publica en un clic.
- Código que busque contenido en páginas (medios en uso, reemplazos en WP-09) debe mirar `blocks` **y** `draft`.
- `page_versions` crece sin límite. Revisar si pesa en los backups.
- Revisar si: hacen falta varios borradores a la vez o publicación programada.
