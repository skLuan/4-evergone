# WP-13 a WP-17: Editor por sección, secciones guardadas, sistema de diseño, header y footer, datos del negocio

Decisiones: ADR-0015 a ADR-0020, aceptadas por Lamb el 22 dic 2026.

**Orden (22 dic, Lamb):** WP-13 va primero. Lamb sigue con el resto del programa mientras los diseñadores rehacen las páginas en el sistema nuevo.

1. **WP-13**: el editor. Después **WP-17** (datos del negocio y etiquetas): tiene que estar antes de que entren los diseñadores, para que no escriban el teléfono a mano.
2. **Staging de WP-08** (hosting, deploy y subdominio del panel): los diseñadores necesitan un sitio donde entrar.
3. **Entran los diseñadores.** Tienen el brief v2 y `/_styleguide`, que ya funciona en staging.
4. **WP-16** (header y footer), **WP-14** y **WP-15a**, mientras ellos trabajan. **WP-15b** y los patrones interactivos, después del go-live.

En paralelo: WP-05 y WP-06, que siguen siendo obligatorios para el 30 de enero. WP-09 cambia: los diseñadores arman las páginas y queda pasar textos exactos, imágenes y redirecciones.

**Cuidado con staging:** desde que entren los diseñadores, su base de datos es el contenido real que pasa a producción (WP-11). No se borra ni se vuelve a sembrar, y necesita backup.

## WP-13: Un solo editor con CSS, JS y live preview

### Tareas
1. [x] **Prueba previa:** página con fuentes y CSS del sitio en un `iframe sandbox="allow-scripts"`, en local y con el `.htaccess` de Hostinger. Ya no depende de CORS: las fuentes van incrustadas en `/preview/fonts.css`. Falta verlo en staging (WP-08).
2. [x] **Antes de aceptar JS:** cabecera `Content-Security-Policy: sandbox allow-scripts allow-popups` en `PagePreviewController::show()`, con test.
3. [x] `App\Support\SectionCode`: separar `<style>`, HTML y `<script>`, limpiar cada parte y listar avisos. Única salida del bloque `html`.
4. [x] `App\Support\SectionCss`: aislar por sección, `selector` y `:root`, dejar globales `@keyframes`/`@font-face`/`@property`, eliminar `@import`, URLs externas y `</style`.
5. [x] `HtmlSanitizer`: `button`, `svg`, `canvas`, `video`, `style` y `data-*` solo para el bloque `html`. `rich_text` se queda como está.
6. [x] Campo propio `SectionCodeEditor` (CodeMirror 6): un solo texto, botones verticales CSS · HTML · JS que enfocan y atenúan, `Ctrl+A` completo.
7. [x] Vista `blocks/html.blade.php`: contenedor `data-section`, `<style>`, HTML y `<script>` en función propia con `section`; neutralizar `</script`.
8. [x] `config/sections.php` con librerías propias (GSAP + ScrollTrigger; revisar la licencia) cargadas solo si la página las usa.
9. [x] Preview por sección en **todos** los bloques (ADR-0019): modos Edit / Split / Preview, **Mobile / Tablet / Desktop**, *Replay*, *Preview all*, ~400 ms de espera, errores de JS visibles y carga solo de los visibles.
10. [x] Al publicar, mostrar el JS nuevo o cambiado de cada sección, con los usos raros resaltados.
11. [x] Apagado de emergencia: `SECTION_JS_ENABLED` y un interruptor por sección.
12. [x] `Page::normalize()` compara el código como texto, sin sanearlo.
13. [x] Brief v2: clases del tema primero, formato `<style>` + HTML + `<script>`, `selector`, `section`, prefijo en `@keyframes`, contenido visible sin JS, `prefers-reduced-motion`. Actualizar también `AGENTS.md` y `architecture.md` §7.
14. [x] Ajustes tras la revisión de Lamb (ADR-0021): barra fija con título y dirección, paneles movibles de SEO y Layers, hero en HTML, menos cuadros.

### Criterios de aceptación
- [x] Pegar un texto con las tres partes funciona de una vez, y la animación corre en el live preview sin guardar.
- [x] Cambiar el título de un hero se ve en su preview sin guardar ni salir del editor; el botón *Preview* de página sigue mostrando lo guardado.
- [x] Un bloque con datos incompletos no rompe el editor.
- [x] Una sección con `100vh` no hace crecer el preview sin fin.
- [x] Con una parte enfocada, `Ctrl+A` y `Ctrl+C` copian el código completo.
- [x] El CSS de una sección con `h2 { color: red }` no cambia otra sección ni el header.
- [x] La misma sección dos veces en una página funciona sin errores de JS.
- [x] El JS de un borrador no puede leer la sesión ni llamar a `/admin`, ni en el live preview ni en `/preview/pages/{page}` (probado en navegador).
- [x] Lo que escribe un diseñador no llega al sitio público hasta que un admin publica.
- [x] Con `SECTION_JS_ENABLED=false` no sale ningún JS de sección y el contenido se lee.

### Seguridad que va en otros WP (antes del go-live)
- [ ] WP-08: panel en su propio subdominio.
- [ ] WP-05: CSP en el sitio público, junto con GA4/GTM y la caché de páginas.
- [ ] WP-06: confirmación aparte al publicar JS en una página con formulario.
- [ ] Doble factor para admins (Filament ya lo trae).

## WP-14: Secciones guardadas con versiones

### Tareas
1. [ ] Migraciones y modelos `SavedSection` y `SavedSectionVersion`, policy y recurso *Saved sections*.
2. [ ] *Save to library* por bloque y *Add from library* en el editor de páginas; el bloque guarda `source: { id, version }`.
3. [ ] En la página: versión del bloque, *Update to vN* con antes y después, *Unlink*.
4. [ ] En la sección: *Used in* con casillas y *Update selected*; las modificadas empiezan sin marcar.
5. [ ] Reemplazar todo, o solo estilos y script.
6. [ ] *Update and publish* para admin, solo en páginas sin otros cambios pendientes.
7. [ ] Preview en la lista con el iframe aislado de WP-13.
8. [ ] Seeder con 5–8 secciones base en `fe-*` (`firstOrCreate`).
9. [ ] "Imágenes en uso" mira también las versiones guardadas.

### Criterios de aceptación
- [ ] Guardar una sección de una página e insertarla en otra la reproduce igual, con CSS y JS.
- [ ] Crear una versión nueva no cambia ninguna página.
- [ ] Actualizar 2 de 3 páginas cambia solo esos dos borradores; el sitio público sigue igual hasta publicar.
- [ ] "Solo estilos y script" conserva los textos de la página.
- [ ] Un diseñador no puede borrar la sección de otra persona.

## WP-15a: Sistema de diseño a la vista

### Tareas
1. [ ] Catálogo `resources/design-system/classes.php`; la guía, el brief y `DesignerBriefTest` salen de él.
2. [ ] Página *Design system* con Foundations, Components (ejemplo, nombre, uso, CSS, copiar) y Brief, dentro del panel y con sesión, también en producción.
3. [ ] **Copy brief for AI**.

### Criterios de aceptación
- [ ] Un diseñador encuentra cualquier clase `fe-*`, ve su CSS y la copia sin salir del panel.
- [ ] Una clase nueva en `app.css` sin entrada en el catálogo rompe los tests.

## WP-15b: Sistema de diseño editable

### Tareas
1. [ ] `design_systems` + versiones, borrador y publicación como en ADR-0014.
2. [ ] Editar tokens con selector de color y aviso de contraste.
3. [ ] CSS adicional por clase con *Reset to default* y marca de "modificado".
4. [ ] Editar el texto del brief.
5. [ ] Imprimir los cambios en el layout después de `app.css`; preview sobre la guía y sobre una página.
6. [ ] Limpiar la caché de páginas (WP-05) al publicar.

### Criterios de aceptación
- [ ] Cambiar `--color-brand-800` y publicar cambia todo el sitio sin deploy; restaurar lo devuelve.
- [ ] Un borrador del sistema no cambia el sitio público.
- [ ] Sin cambios guardados, el sitio se ve exactamente como el CSS de Git.

## WP-16: Header y footer editables (ADR-0018)

### Tareas
1. [ ] `site_parts` y `site_part_versions`; sacar de `Page` la lógica de borrador, publicación e historial para compartirla.
2. [ ] *Header & footer* en el panel con el editor de WP-13, *Reset to theme default* y preview sobre una página elegida.
3. [ ] Versión inicial: el header y el footer actuales convertidos a HTML con etiquetas, como borrador.
4. [ ] Layout: "Skip to content" fuera del header, `aria-current` automático y el del tema como respaldo.
5. [ ] `HtmlSanitizer`: `address`, `hidden`, `aria-expanded`, `aria-controls`, `aria-current`.
6. [ ] Controles al publicar: teléfono, navegación, enlaces legales, licencia, aviso de SMS y enlaces rotos.
7. [ ] Actualizar brief, `AGENTS.md` y `architecture.md`.

### Criterios de aceptación
- [ ] Sin nada publicado, el sitio se ve igual que hoy.
- [ ] Cambiar un enlace del menú y publicar lo cambia en todas las páginas sin deploy; restaurar lo devuelve.
- [ ] No se puede publicar un footer sin el enlace a Privacy Policy.
- [ ] El menú móvil funciona con teclado y con `SECTION_JS_ENABLED=false`.

## WP-17: Datos del negocio y etiquetas (ADR-0020)

### Tareas
1. [ ] Tabla `business_info` con historial y `App\Support\BusinessInfo`, con `config/site.php` como valor inicial.
2. [ ] Página *Business info*: grupos, datos propios, botón de copiar etiqueta y confirmación con antes y después. Edita solo el admin.
3. [ ] Etiquetas en bloques, header, footer y SEO: se reemplazan antes de limpiar el HTML, como texto, y no dentro de `<style>` ni `<script>`. `BlockFields::url()` acepta las de enlace.
4. [ ] Cambiar las lecturas de `config('site.*')` de estos datos en vistas, correos y `Page::documentTitle()`.
5. [ ] *Insert business info* en el editor y aviso de etiquetas que no existen.
6. [ ] *Used in* y *Find hard-coded values*, con reemplazo en borrador. Pasarlo por las páginas sembradas, que ya tienen el teléfono escrito a mano.
7. [ ] Actualizar brief (con `{{phone_link}}`), regla 1 de `AGENTS.md`, `architecture.md` y WP-05 (JSON-LD desde `BusinessInfo`).

### Criterios de aceptación
- [ ] Cambiar el teléfono lo cambia en header, footer, bloques y correos sin deploy, con el `tel:` correcto; restaurar lo devuelve.
- [ ] Un diseñador ve los datos y no puede editarlos.
- [ ] `{{ config('app.key') }}` y `@php` salen como texto, sin ejecutarse; un valor con `<script>` sale como texto.
- [ ] Un deploy no pisa los datos editados.
- [ ] No quedan teléfonos escritos a mano sin avisar.

## Después: patrones interactivos
Cuando una animación se repita en varias secciones, pasarla a `resources/js/patterns/` como clase `fe-fx-*` y documentarla en la pestaña *Interactions* (ADR-0016).
