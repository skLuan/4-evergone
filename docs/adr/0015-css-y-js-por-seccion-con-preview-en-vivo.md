# ADR-0015: CSS y JS por sección, en un solo editor y con preview en vivo

- **Estado:** Aceptado · implementado en WP-13 (faltan las capas 7 a 10)
- **Fecha:** 2026-12-22 (ajustado el mismo día con los comentarios de Lamb)
- **Decide:** Lamb
- **Reemplaza en parte:** ADR-0003 (punto 2, "nada de `<script>` ni `<style>`"), ADR-0010 (consecuencia "el bloque HTML no puede depender de JS") y ADR-0011 (qué se permite, y sanear al guardar). También `architecture.md` §7.

## Contexto

- Los diseñadores reciben de la IA un solo texto con `<style>`, HTML y `<script>`. En Squarespace lo pegan tal cual y las animaciones funcionan. Hoy nuestro bloque `html` borra el estilo y el script al guardar.
- No quieren copiar tres cosas en tres lugares. Quieren un solo texto y llegar a cada parte con un clic.
- Van a rehacer las páginas en este sistema mientras el resto del programa sigue: el editor va primero.
- El sitio captura leads, y el panel vive en el mismo dominio que el sitio (`/admin`). **JS que corre en nuestro dominio puede actuar como el usuario que tenga sesión abierta**: si un admin abre un borrador con JS malicioso, ese JS podría publicar o crear usuarios. Que la cookie sea `HttpOnly` no lo evita.
- ADR-0014 ya da un control útil: nada llega al público hasta que un admin publica.
- En producción no hay Node: no se puede compilar CSS ni JS al guardar.

## Decisión

**El bloque `html` es un solo texto, tal como lo entrega la IA. El JS de un borrador solo corre en un iframe aislado; en el sitio público corre después de que un admin lo publica.**

### 1. Un solo editor
- Un editor grande con todo el código: `<style>` + HTML + `<script>`. **`Ctrl+A` selecciona todo** y `Ctrl+C` lo devuelve completo a la IA.
- A un lado, botones verticales **CSS · HTML · JS**. **No son pestañas**: llevan a esa parte y atenúan el resto para que se sienta aislada. El texto sigue siendo uno. Otro clic, `Esc` o `Ctrl+A` quitan el efecto.
- El botón de una parte que no existe agrega su etiqueta vacía (`<style></style>` o `<script></script>`) y pone el cursor adentro.
- Se guarda el texto **como se pegó**, en la clave `html` que ya existe: los bloques actuales sirven sin migración. Se separa y se limpia al mostrarlo (`App\Support\SectionCode`), que es la única salida permitida.
- Lo que no se va a mostrar (un `<h1>`, un CDN, un `onclick`) aparece como aviso en el editor; hoy desaparece en silencio.
- `CodeEditor` de Filament no permite atenuar partes. Se hace un campo propio con CodeMirror 6, la misma librería.

### 2. CSS de la sección
- Es un complemento: primero las clases del tema (`fe-*`), CSS propio solo si hace falta.
- **Solo afecta a esa sección**, como en Elementor. **`selector`** es la sección: `selector .card { … }`.
- El servidor antepone `[data-section="…"]` a cada selector (`App\Support\SectionCss`), también dentro de `@media`. `@keyframes`, `@font-face` y `@property` quedan globales. `:root`, `html` y `body` pasan a significar "esta sección".
- *Cambio al implementar:* la propuesta era envolver todo con anidado nativo. Anteponer da el mismo resultado, funciona en más navegadores y no obliga a mover los `@keyframes`.
- Gana a las clases `fe-*` sin `!important`, porque estas viven en `@layer components`.
- Se eliminan `@import` y las URLs externas (fuentes, imágenes).

### 3. JS de la sección
- Se imprime justo después del HTML, como en Squarespace, dentro de una función propia. Dos secciones con `const cards` no chocan.
- **`section`** es el elemento de la sección. `document.querySelector` también funciona.
- `<script src="…">` externo no se imprime. Las librerías salen de una lista propia (`config/sections.php`), servidas desde nuestro dominio y solo donde se usan. Se empieza con GSAP + ScrollTrigger. Si la IA pega el CDN de una de la lista, se cambia por la nuestra.
- `on*=""` y `javascript:` siguen prohibidos.
- Por ahora todo el JS va en este editor. Lo que se repita pasa a ser un patrón del sistema de diseño (ADR-0016).

### 4. HTML
- El saneador se queda. Para este bloque también permite `button`, `svg` y sus formas, `canvas`, `video`, `style=""` y `data-*`.
- `form` e `input` siguen fuera: los formularios son de WP-06 (regla 6 de `AGENTS.md`).

### 5. Live preview
Es el preview por sección de ADR-0019, que lo lleva a todos los bloques.

- Un botón divide la pantalla: código a la izquierda, resultado a la derecha, con vistas **Mobile (375 px) · Tablet (768 px) · Desktop (1280 px)**. Desktop se escala para caber.
- Al dejar de escribir (~400 ms) el panel envía el código sin guardar; el servidor lo pasa por la misma limpieza y la misma vista que el sitio. Lo que se ve es lo que saldría publicado.
- Los errores de JS aparecen debajo del preview.
- Segunda fase: pestaña aparte que se actualiza sola, con la página completa.

## Seguridad

### Cómo lo resuelven otros

| | Quién puede pegar scripts | Al editar | Al publicar |
|---|---|---|---|
| **WordPress** | Permiso `unfiltered_html`: administradores y editores; en multisite solo el super admin. A los demás se les quita. `DISALLOW_UNFILTERED_HTML` lo apaga para todos | Confía en quien tiene el permiso | Sin revisión del código |
| **Squarespace** | Depende del plan contratado | A veces no muestra el código con sesión abierta y ofrece *Preview in Safe Mode*; `/safe` apaga el código si rompe el editor | Sin revisión que hayamos encontrado |
| **Nosotros** | Diseñador y admin | Siempre en un iframe aislado | Un admin ve el código que cambió y aprueba |

WordPress sí se preocupa, pero decide por **persona**: con el permiso, el script entra tal cual. Squarespace protege la **sesión** de quien edita. Tomamos las dos ideas y sumamos la revisión al publicar.

### Capas

**Obligatorias en WP-13, antes de dar acceso a diseñadores:**
1. **Iframe aislado** en el live preview: `sandbox="allow-scripts"` sin `allow-same-origin`. No ve la sesión ni puede llamar al panel.
2. **`/preview/pages/{page}` aislada** con la cabecera `Content-Security-Policy: sandbox allow-scripts allow-popups`. Hoy corre en el dominio del panel.
3. **Revisión al publicar**: el admin ve el JS nuevo o cambiado de cada sección. Se resaltan usos raros (`fetch`, `eval`, `document.cookie`, `localStorage`, `/admin`). Es una ayuda para revisar, no una barrera: se puede ofuscar.
4. **Sin scripts externos**: un CDN hackeado o cambiado no nos afecta.
5. **Apagado de emergencia**: `SECTION_JS_ENABLED=false` quita el JS de todas las secciones, y un interruptor lo quita de una sola. Es nuestro `/safe`. El contenido se sigue leyendo.
6. **Historial**: quién escribió, quién publicó y volver atrás (ADR-0014, ya existe).

**Antes del go-live:**

7. **Panel en su propio subdominio** (`admin.…`), con cookie solo de ese host. Así el JS publicado tampoco alcanza la sesión del admin. Es la capa que más protege después del iframe. Se hace en WP-08.
8. **Política de contenido (CSP) en el sitio público**: solo corren los scripts que imprimió el servidor y `connect-src` limita a dónde pueden enviar datos (nuestro dominio y Analytics). Reduce el robo de datos, no lo impide del todo.
9. **Páginas con formulario**: un JS ahí puede leer lo que escribe el visitante. Publicar JS en una página con formulario pide una confirmación aparte.
10. **Doble factor** para los admins: el control final depende de esas cuentas.

## Alternativas consideradas

| Tema | Opción | A favor | En contra |
|---|---|---|---|
| Editor | Tres pestañas con campos separados | Más simple de validar | Rompe `Ctrl+A`; descartada por Lamb |
| Editor | Un editor sin botones | Lo más simple | Difícil de recorrer en secciones largas |
| Editor | **Un editor con botones de enfoque (elegida)** | Un solo texto y navegación rápida | Campo propio que mantener |
| JS | Sin JS; pedir bloques a desarrollo | Sin riesgo nuevo | Cada animación espera a desarrollo |
| JS | Permiso por persona, como WordPress | Simple | No protege si la IA entrega algo malo a alguien de confianza |
| JS | Cada sección en un iframe también en el sitio | Aislamiento total | Malo para SEO, alto y rendimiento |
| JS | **Borrador aislado + publica un admin (elegida)** | Flujo de Squarespace con control | El admin responde por lo que publica |
| CSS | Shadow DOM | Aislamiento total | Las clases `fe-*` dejan de funcionar adentro |
| CSS | `@scope` | Hecho para esto | Soporte reciente en Firefox; sin soporte se pierde todo el estilo |
| CSS | Anidado nativo | Navegadores desde finales de 2023; sin compilar | Hay que sacar los `@keyframes` |
| CSS | **Anteponer la sección a cada selector (elegida)** | Funciona en cualquier navegador | Un lector de CSS propio que mantener |

## Consecuencias

- Pegar desde la IA funciona sin pedir ayuda a desarrollo.
- El saneador deja de ser la barrera del bloque `html`: ahora lo son **el aislamiento y la revisión al publicar**. Quitar cualquiera de las dos reabre el riesgo.
- La base guarda código sin limpiar: nada puede imprimir `data.html` sin pasar por `SectionCode`. Un test lo vigila.
- Más libertad es menos uniformidad: el brief pide `fe-*` primero.
- Una animación que arranca con `opacity: 0` deja el contenido invisible si el JS falla. El brief pide esconder solo bajo `.js` y respetar `prefers-reduced-motion`.
- Los nombres de `@keyframes` son globales: dos `fadeIn` distintos chocan. El brief pide un prefijo.
- El rendimiento (LCP < 2,5 s) depende también de lo que peguen: medir en WP-10.
- Revisar si: entran diseñadores que no conocemos, o si hace falta CSS o JS en los bloques estructurados.

## Comprobado

- **Comprobado:** `symfony/html-sanitizer` no acepta el comodín `data-*`. Hay que permitir por nombre los que traiga cada HTML. Escribe `viewBox` en minúsculas; el navegador lo corrige al leer el HTML.
- Dentro del iframe aislado las fuentes y los módulos de JS necesitan CORS. En vez de depender de cabeceras del hosting, `/preview/fonts.css` entrega las fuentes incrustadas y `app.js` se carga como script normal.
- En Chrome, el script de un borrador no lee cookies, `localStorage` ni el panel, y su `fetch('/admin/users')` queda bloqueado.

## Fuentes

- WordPress: [Roles and Capabilities](https://wordpress.org/documentation/article/roles-and-capabilities/), [capabilities.php](https://core.svn.wordpress.org/trunk/wp-includes/capabilities.php).
- Squarespace: [Code blocks](https://support.squarespace.com/hc/en-us/articles/206543167-Code-blocks); `/safe` viene de su [foro](https://forum.squarespace.com/topic/185282-after-adding-code-block-with-javascript-edit-page-broken/), no de la documentación.
- MDN: [CSP sandbox](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Content-Security-Policy/sandbox), [iframe](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/iframe).
