# Brief para diseñadores y sus agentes (bloque HTML)

> Pega este documento completo como instrucciones de sistema de tu agente antes de pedirle una sección. Estado: **borrador**; la librería de clases se completa en WP-02/WP-03.

## Qué estás construyendo
Una **sección** del cuerpo de una página de 4-evergone.com. El header y el footer ya existen y no se tocan. Tu HTML se pega en un bloque "HTML" dentro del editor de páginas en `/admin`.

## Marca
- Verde bosque `#1a4a2e` (primario). Fondo claro, texto oscuro.
- Tipografías: **DM Serif Display** (títulos) y **DM Sans** (texto). Ya están cargadas: no agregues `<link>` a Google Fonts.
- Audiencia: juntas de HOA, property managers, CAMs y directores de facilities en West Palm Beach / Palm Beach County. Tono profesional, concreto, B2B. Contenido en **inglés**.
- Teléfono: siempre `<a href="tel:+19545147295">(954) 514-7295</a>`.

## Reglas del HTML
1. Solo HTML semántico: `section`, `div`, `h2`–`h4`, `p`, `ul/ol/li`, `a`, `img`, `figure`, `blockquote`, `table`.
2. **Nada de** `<script>`, `<style>`, `<link>`, atributos `style=""`, `onclick`/`on*`, Tailwind por CDN ni frameworks. Se eliminan al guardar.
3. **No uses `<h1>`**: la página ya tiene uno (lo pone el bloque Hero o el título).
4. Solo las clases de la lista de abajo. Una clase que no esté en la lista no tiene estilos.
5. Imágenes: súbelas primero a la biblioteca de medios y usa esa URL. Siempre con `alt` descriptivo, `width` y `height`.
6. Enlaces internos relativos (`/contact`, `/lawn-service`).
7. iframes solo de YouTube, Vimeo o Google Maps.

## Clases disponibles (v0)
| Clase | Uso |
|---|---|
| `fe-section` | Contenedor de sección con espaciado vertical estándar |
| `fe-section--muted` | Sección con fondo suave |
| `fe-section--brand` | Sección con fondo verde de marca y texto claro |
| `fe-container` | Ancho máximo y márgenes laterales |
| `fe-eyebrow` | Texto pequeño en mayúsculas sobre un título |
| `fe-heading` | Título de sección (h2) |
| `fe-lead` | Párrafo introductorio más grande |
| `fe-prose` | Texto largo con estilos de tipografía |
| `fe-grid-2`, `fe-grid-3`, `fe-grid-4` | Grillas responsivas |
| `fe-card` | Tarjeta con borde y padding |
| `fe-stat`, `fe-stat__value`, `fe-stat__label` | Cifra destacada |
| `fe-btn`, `fe-btn--primary`, `fe-btn--ghost` | Botones |
| `fe-actions` | Fila de botones con espacio entre ellos |
| `fe-list-check` | Lista con check |
| `text-center`, `mx-auto`, `mt-0…8`, `mb-0…8` (pares) | Utilidades sueltas permitidas |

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
    <a class="fe-btn fe-btn--primary" href="/contact">Request a Property Assessment</a>
  </div>
</section>
```
