# ADR-0018: Header y footer editables como HTML desde el panel

- **Estado:** Aceptado · pendiente de implementar (WP-16)
- **Fecha:** 2026-12-22
- **Decide:** Lamb
- **Reemplaza en parte:** ADR-0002 y ADR-0010, donde header y footer son del tema y no se editan desde el admin. Depende de ADR-0015 (editor), ADR-0019 (preview) y ADR-0020 (datos del negocio).

## Contexto

- Hoy son dos vistas de Blade (`resources/views/partials/`) con datos de `config/site.php`. Cambiar un enlace del menú pide un deploy.
- Se quieren editar igual que una sección de página: un HTML que se monta, con su CSS y su JS.
- Salen en **todas** las páginas. Un error ahí no rompe una página, rompe el sitio.
- Llevan datos que no pueden quedar mal: el teléfono oficial (regla 1 de `AGENTS.md`), la licencia, el aviso de SMS y los enlaces legales.

## Decisión

**Header y footer se editan con el mismo editor de las secciones, con borrador, publicación por admin e historial. Si no hay nada publicado, sale el del tema.**

### En el panel
- Entrada **Header & footer** en el menú, con dos elementos fijos. No se crean ni se borran.
- Mismo editor de ADR-0015: un solo texto, `Ctrl+A` completo, botones CSS · HTML · JS, `selector` y `section`.
- Se empieza desde el **actual** convertido a HTML, no desde cero. **Reset to theme default** vuelve al del tema.
- El preview lo muestra sobre una página real elegida de una lista, en Mobile, Tablet y Desktop. En móvil se puede abrir el menú.

### Datos
- Tabla `site_parts`: `key` (`header` | `footer`), `html`, `draft`, `published_at`; y `site_part_versions` para el historial.
- Mismo flujo que las páginas (ADR-0014): guardar no cambia el sitio; publica un admin. La lógica de `Page` se comparte, no se copia.

### Datos del negocio con etiquetas
- El teléfono, la licencia, el horario y los demás datos no se escriben a mano: se usan las etiquetas de **ADR-0020** (`{{phone}}`, `{{license}}`, `{{sms_notice}}`…), que se editan en *Business info*.

### Lo que pone el sitio, no el HTML
- El enlace "Skip to content" pasa al layout: no se puede borrar por accidente.
- El enlace de la página actual se marca solo (`aria-current="page"`).
- El menú móvil y el desplegable siguen con `resources/js/app.js`: basta conservar `data-menu-toggle`, `data-menu-panel` y `data-dropdown`. Quien quiera otro menú escribe su JS.
- Un header fijo se hace con `selector { position: sticky; top: 0; }`. Tiene que ir en `selector`: puesto en un elemento de adentro no se queda fijo, porque su contenedor mide lo mismo que él.

### Controles al publicar
- **No deja publicar** si el header no tiene enlace de teléfono o de navegación, o si el footer no tiene Privacy Policy, Terms & Conditions, licencia y aviso de SMS.
- Avisa si un enlace interno apunta a una página que no existe o no está publicada.
- El JS de aquí corre en todas las páginas, también donde hay formularios: pide siempre la confirmación aparte de ADR-0015.
- Si el contenido guardado falla al mostrarse, sale el del tema y el error queda en el log.
- El apagado de emergencia (`SECTION_JS_ENABLED`) también los cubre, y el menú móvil del tema sigue funcionando.

## Alternativas consideradas

| Opción | Complejidad | A favor | En contra |
|---|---|---|---|
| Dejarlos en código | Ninguna | No se rompen | Cada enlace es un deploy |
| Formulario con campos (logo, menú, columnas) | Media | Difícil de romper; apto para el cliente | El diseño sigue fijo; no es lo que se pidió |
| Una `Page` especial | Baja | Reutiliza todo | Mezcla slug, SEO y sitemap con algo que no es una página |
| **HTML con el mismo editor (elegida)** | Media | Libertad total y una sola forma de trabajar | Quien edita el menú edita HTML |

## Consecuencias

- Los diseñadores rehacen el sitio completo, no solo el cuerpo.
- Las vistas de Blade se quedan como respaldo. Además mantienen compiladas las clases de Tailwind que usa el header actual: fuera de las permitidas en el brief, una clase nueva de Tailwind no tiene estilo aquí.
- El menú existe dos veces en el HTML (escritorio y móvil): cambiar un enlace es cambiarlo en ambos.
- El saneador debe permitir `address`, `hidden`, `aria-expanded`, `aria-controls` y `aria-current`, que hoy no están en su lista.
- Publicar uno de los dos limpia la caché de **todas** las páginas (WP-05).
- El JSON-LD (WP-05) lee los datos de ADR-0020, no este HTML.
- Revisar si: el cliente quiere cambiar el menú sin tocar HTML (haría falta un editor de menú con su propia etiqueta), o si una landing necesita otro header.
