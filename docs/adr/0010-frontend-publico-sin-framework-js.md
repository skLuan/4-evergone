# ADR-0010: Front-end público con Blade + Tailwind y JS mínimo sin framework

- **Estado:** Propuesto
- **Fecha:** 2026-12-17
- **Decide:** Lamb
- **Cambiado por ADR-0015:** el bloque `html` sí puede traer su propio JS. El JS del tema sigue sin framework.

## Contexto

- WP-02 construye el tema: header con menú móvil, dropdown de "Services", footer y la librería `fe-*` (ADR-0003).
- El requisito no funcional es LCP < 2,5 s en móvil y Lighthouse ≥ 90 en rendimiento y accesibilidad (ver `architecture.md` §1 y WP-02).
- Filament trae Alpine.js y Livewire, pero solo dentro de `/admin`. El sitio público hoy carga un `app.js` vacío.
- Las interacciones públicas previstas son pocas: abrir/cerrar el menú móvil, el dropdown de servicios, el FAQ (WP-03, se resuelve con `<details>`) y los formularios (WP-06, envío normal con POST).
- WP-02 pedía fuentes en `public/fonts`; WP-00 ya las resolvió con `laravel-vite-plugin/fonts`, que las descarga en el build y las sirve desde nuestro dominio con hash en el nombre.

## Decisión

1. **Sin framework JS en el sitio público.** Nada de Alpine, Livewire, React ni jQuery en las páginas públicas. `resources/js/app.js` tiene JavaScript nativo, pequeño y de mejora progresiva: el HTML funciona y se lee sin JS; el JS solo agrega comodidad (cerrar con `Esc`, cerrar al hacer clic fuera, bloquear el scroll con el menú abierto).
2. **Patrones accesibles con HTML nativo primero.** Dropdown de escritorio y FAQ con `<details>/<summary>`. Menú móvil con `<button aria-expanded aria-controls>` y un panel con `hidden`. Sin JS, el botón del menú no aparece y la navegación queda en el footer y en el botón de llamada. La única línea de JS en línea es la que cambia `no-js` por `js` en `<html>` antes de pintar (evita que el botón aparezca y desaparezca).
3. **Fuentes auto-hospedadas vía `laravel-vite-plugin/fonts`** (DM Sans 400/500/700 y DM Serif Display 400, `font-display: swap`, preload con `@fonts`). No se copian archivos a `public/fonts`. Ninguna petición a Google Fonts ni a CDNs.
4. **Tokens y componentes en un solo archivo**: `resources/css/app.css` (`@theme` + `@layer components`). Header y footer usan las mismas clases `fe-*` que los diseñadores (más unas pocas `site-*` propias del tema que no se documentan para ellos), así el tema y el HTML de la base comparten estilos.
5. **Guía de estilos en `/_styleguide`**, que responde 404 cuando el entorno es `production`. Renderiza todas las clases `fe-*` y sirve como fuente de verdad visual para `docs/designers/brief.md`.

## Alternativas consideradas

| Opción | A favor | En contra |
|---|---|---|
| Alpine.js en el sitio público | Sintaxis cómoda, el equipo la conoce por Filament | ~15 kB extra para dos interacciones; tienta a meter lógica en el HTML de diseñadores (`x-data`, que el saneador tendría que permitir) |
| Livewire en páginas públicas | Formularios reactivos | Requests extra, peor caché de página (WP-05), más superficie para el bloque HTML |
| **JS nativo + HTML nativo (elegida)** | 0 dependencias, < 2 kB, funciona sin JS | Hay que escribir a mano los detalles de accesibilidad (foco, `Esc`, `aria-expanded`) |
| Fuentes copiadas a `public/fonts` | Control total de los archivos | Trabajo manual de subconjuntos y `@font-face`; el plugin ya lo hace con hash y preload |

## Consecuencias

- El bloque HTML de diseñadores no puede depender de JS: si una sección necesita interacción (carrusel, tabs), se pide un bloque estructurado al equipo.
- Los tests de las páginas no necesitan navegador para comprobar navegación: todo enlace del header está en el HTML.
- Revisar si aparece una interacción compleja en el sitio público (cotizador, mapa interactivo): ahí sí se justificaría Alpine solo en esa página.
