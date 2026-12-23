# Brief para diseñadores y sus agentes (bloque HTML)

> Pega este documento completo como instrucciones de sistema de tu agente antes de pedirle una sección. Estado: **v2** (WP-13): la sección puede traer su propio CSS y JS.

## Qué estás construyendo
Una **sección** del cuerpo de una página de 4-evergone.com. El header y el footer ya existen y no se tocan. Tu código se pega, completo y de una vez, en un bloque "HTML" (o "Hero (H1)", si es el encabezado de la página) dentro del editor de páginas en `/admin`.

## Formato de entrega
Un solo texto, en este orden. `<style>` y `<script>` son opcionales: si las clases del tema alcanzan, entrega solo HTML.

```html
<style>
  selector .assess-card { transition: transform .3s; }
</style>

<section class="fe-section">…</section>

<script>
  section.querySelectorAll('.assess-card').forEach((card) => { /* … */ });
</script>
```

No entregues una página completa (`<html>`, `<head>`, `<body>`).

## Marca
- Verde bosque `#1a4a2e` (primario). Fondo claro, texto oscuro.
- Tipografías: **DM Serif Display** (títulos) y **DM Sans** (texto). Ya están cargadas: no agregues `<link>` a Google Fonts.
- Audiencia: juntas de HOA, property managers, CAMs y directores de facilities en West Palm Beach / Palm Beach County. Tono profesional, concreto, B2B. Contenido en **inglés**.
- Teléfono: siempre `<a href="tel:+19545147295">(954) 514-7295</a>`.

## Reglas del HTML
1. Solo HTML semántico: `section`, `div`, `h2`–`h4` (`h1` solo en el hero), `p`, `ul/ol/li`, `a`, `img`, `figure`, `figcaption`, `blockquote`, `table`, `details/summary`.
2. También se permiten `button`, `svg`, `canvas`, `video`, `style=""`, `data-*` y `aria-*`. **Nada de** `<link>`, `onclick`/`on*`, `javascript:`, `<form>`, `<input>`, Tailwind por CDN ni frameworks: no se muestran, y el editor avisa qué quitó.
3. **`<h1>` solo en el hero.** El hero se pega en el bloque "Hero (H1)" con la opción HTML y lleva **un** `<h1>` con el título principal. En cualquier otra sección empieza en `<h2>`: un `<h1>` se convierte en `<h2>`.
4. **Primero las clases de la lista de abajo.** Escribe CSS propio solo para lo que no cubren, con nombres de clase propios que no empiecen con `fe-`.
5. Imágenes: súbelas primero en **Media library** (`/admin/media`) y copia la columna "URL for HTML blocks" (empieza con `/storage/`). Siempre con `alt` descriptivo, `width` y `height`. Una imagen enlazada desde otro sitio (por ejemplo, el CDN de Squarespace) no se muestra.
6. Enlaces internos relativos (`/contact`, `/lawn-service`).
7. iframes solo de YouTube, Vimeo o Google Maps.
8. Los acordeones se hacen con `fe-faq` y `<details>`, sin JavaScript.

## Reglas del CSS (`<style>`)
1. Solo afecta a tu sección. **`selector`** es la sección completa: `selector { … }`, `selector .card { … }`. Un `h2 { … }` cambia solo los `h2` de tu sección.
2. Usa los colores del tema: `var(--color-brand-700)` y los demás tokens de `resources/css/app.css`.
3. Ponle un prefijo propio a cada `@keyframes` (`assess-fade-in`, no `fadeIn`): esos nombres son de toda la página.
4. Sin `@import`, sin fuentes externas y sin imágenes de otros sitios.
5. Diseña para móvil (375 px), tablet (768 px) y escritorio (1280 px).

## Reglas del JavaScript (`<script>`)
1. **`section`** es el elemento de tu sección. Busca dentro de él: `section.querySelector('.card')`.
2. El script corre cuando el HTML de tu sección ya existe. No uses `DOMContentLoaded` ni `window.onload`.
3. Librerías disponibles: **GSAP** y **ScrollTrigger**. Se cargan solas si las usas (`gsap.to(…)`); no agregues `<script src>`. Cualquier otra se ignora.
4. **El contenido se debe leer aunque el script falle.** Si algo empieza oculto, escóndelo solo bajo `.js`: `.js .assess-card { opacity: 0; }`.
5. Respeta a quien pide menos movimiento: `if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;`. Si usaste `.js` para ocultar, muestra el contenido antes de salir.
6. No envíes ni guardes datos (`fetch`, cookies, `localStorage`) y no toques nada fuera de tu sección. Un admin lee el script antes de publicarlo.

## Clases disponibles
Puedes verlas todas renderizadas en `/_styleguide` (local y staging). Otra clase no tiene estilos, salvo que la definas en tu `<style>`. **Esta tabla es el contrato**: un test compara la tabla con `resources/css/app.css` y falla si no coinciden.

### Estructura
| Clase | Uso |
|---|---|
| `fe-section` | Sección con espaciado vertical estándar |
| `fe-section--tight` | Sección con menos espacio vertical (combinar con `fe-section`) |
| `fe-section--muted` | Sección con fondo verde muy suave |
| `fe-section--brand` | Sección con fondo verde de marca; el texto, botones, tarjetas y cifras se adaptan solos |
| `fe-container` | Ancho máximo y márgenes laterales |
| `fe-stack` | Separa verticalmente los hijos directos |
| `fe-split` | Dos columnas (texto + imagen) desde tablet; una en móvil |
| `fe-grid-2`, `fe-grid-3`, `fe-grid-4` | Grillas responsivas |

### Tipografía
| Clase | Uso |
|---|---|
| `fe-eyebrow` | Texto corto sobre un título, en minúsculas normales. Úsalo solo si aporta información (no en cada sección) |
| `fe-display` | Título muy grande en un `<h2>` para una frase destacada (el `<h1>` lo pone el sitio) |
| `fe-heading` | Título de sección (`<h2>`) |
| `fe-subheading` | Título menor (`<h3>`) fuera de tarjetas |
| `fe-lead` | Párrafo introductorio más grande |
| `fe-muted` | Texto secundario (notas, fuentes, fechas) |
| `fe-prose` | Texto largo: estiliza `h2`, `h3`, listas, enlaces y `blockquote` dentro |
| `fe-link` | Enlace en línea fuera de `fe-prose` |

### Piezas
| Clase | Uso |
|---|---|
| `fe-card` | Panel con borde para agrupar contenido |
| `fe-card--accent` | Tarjeta con borde superior verde (combinar con `fe-card`) |
| `fe-stat`, `fe-stat__value`, `fe-stat__label` | Cifra destacada con su etiqueta |
| `fe-quote`, `fe-quote__author` | Testimonio: `<figure class="fe-quote"><blockquote>…</blockquote><figcaption class="fe-quote__author"><strong>Nombre</strong>Cargo</figcaption></figure>` |
| `fe-badge` | Etiqueta corta (licencia, certificación) |
| `fe-callout` | Nota destacada con borde lateral |
| `fe-figure` | `<figure>` con imagen y `figcaption` |
| `fe-media` | Imagen con esquinas redondeadas que llena su columna |
| `fe-list-check` | Lista con check |
| `fe-steps` | Lista ordenada (`<ol>`) numerada automáticamente. Solo para secuencias reales (pasos, cronologías) |
| `fe-faq` | Contenedor de preguntas con `<details><summary>Pregunta</summary><p>Respuesta</p></details>` |
| `fe-table` | Tabla simple; envuélvela en `<div class="overflow-x-auto">` si es ancha |

### Acciones
| Clase | Uso |
|---|---|
| `fe-btn`, `fe-btn--primary`, `fe-btn--ghost` | Botones (siempre `fe-btn` + una variante) |
| `fe-actions` | Fila de botones con espacio entre ellos |

### Utilidades sueltas permitidas
| Clase | Uso |
|---|---|
| `text-center`, `text-balance`, `mx-auto`, `sr-only` | Alinear, equilibrar líneas de un título, centrar un bloque, texto solo para lectores de pantalla |
| `mt-0`, `mt-2`, `mt-4`, `mt-6`, `mt-8`, `mt-12`, `mb-0`, `mb-2`, `mb-4`, `mb-6`, `mb-8`, `mb-12` | Márgenes verticales |

## Plantilla de ejemplo
Hay secciones completas, con `<style>` y `<script>`, en `docs/designers/sections/`.

```html
<section class="fe-section">
  <div class="fe-container">
    <p class="fe-eyebrow">Who we serve</p>
    <h2 class="fe-heading">Built for HOA boards, CAMs and commercial property managers</h2>
    <div class="fe-grid-3">
      <article class="fe-card">
        <h3>HOA &amp; COA Boards</h3>
        <ul class="fe-list-check">
          <li>Board-ready inspection reports</li>
          <li>Before/after photos</li>
        </ul>
      </article>
    </div>
    <div class="fe-actions">
      <a class="fe-btn fe-btn--primary" href="/contact">Request a Property Assessment</a>
      <a class="fe-btn fe-btn--ghost" href="tel:+19545147295">(954) 514-7295</a>
    </div>
  </div>
</section>
```
