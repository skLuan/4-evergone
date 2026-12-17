# Brief para diseñadores y sus agentes (bloque HTML)

> Pega este documento completo como instrucciones de sistema de tu agente antes de pedirle una sección. Estado: **v1** (WP-02). Los bloques estructurados llegan en WP-03.

## Qué estás construyendo
Una **sección** del cuerpo de una página de 4-evergone.com. El header y el footer ya existen y no se tocan. Tu HTML se pega en un bloque "HTML" dentro del editor de páginas en `/admin`.

## Marca
- Verde bosque `#1a4a2e` (primario). Fondo claro, texto oscuro.
- Tipografías: **DM Serif Display** (títulos) y **DM Sans** (texto). Ya están cargadas: no agregues `<link>` a Google Fonts.
- Audiencia: juntas de HOA, property managers, CAMs y directores de facilities en West Palm Beach / Palm Beach County. Tono profesional, concreto, B2B. Contenido en **inglés**.
- Teléfono: siempre `<a href="tel:+19545147295">(954) 514-7295</a>`.

## Reglas del HTML
1. Solo HTML semántico: `section`, `div`, `h2`–`h4`, `p`, `ul/ol/li`, `a`, `img`, `figure`, `figcaption`, `blockquote`, `table`, `details/summary`.
2. **Nada de** `<script>`, `<style>`, `<link>`, atributos `style=""`, `onclick`/`on*`, Tailwind por CDN ni frameworks. Se eliminan al guardar.
3. **No uses `<h1>`**: la página ya tiene uno (lo pone el bloque Hero o el título).
4. Solo las clases de la lista de abajo. Una clase que no esté en la lista no tiene estilos.
5. Imágenes: súbelas primero en **Media library** (`/admin/media`) y copia la columna "URL for HTML blocks" (empieza con `/storage/`). Siempre con `alt` descriptivo, `width` y `height`. Una imagen enlazada desde otro sitio (por ejemplo, el CDN de Squarespace) se elimina al guardar.
6. Enlaces internos relativos (`/contact`, `/lawn-service`).
7. iframes solo de YouTube, Vimeo o Google Maps.
8. Nada de JavaScript ni atributos `x-*`/`data-*` para comportamiento: si una sección necesita interacción (tabs, carrusel), pide un bloque al equipo (ADR-0009). Los acordeones se hacen con `fe-faq` y `<details>`.

## Clases disponibles (v1)
Puedes verlas todas renderizadas en `/_styleguide` (local y staging). Una clase que no esté en esta tabla no tiene estilos. **Esta tabla es el contrato**: un test compara la tabla con `resources/css/app.css` y falla si no coinciden.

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
