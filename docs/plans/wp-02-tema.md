# WP-02: Tema (layout, header, footer, librería `fe-*`)

## Objetivo
Que el sitio se vea como la marca 4-Evergone y que exista la librería de clases que usan los diseñadores (ADR-0003).

## Tareas
1. Tokens en `resources/css/app.css` (Tailwind v4 `@theme`): verde `#1a4a2e` y su escala, neutros, radios, sombras; fuentes DM Serif Display + DM Sans **auto-hospedadas** (vía `laravel-vite-plugin/fonts`, ver ADR-0010; no hace falta `public/fonts`).
2. Componentes `fe-*` listados en `docs/designers/brief.md` (`@layer components`). Si alguna utilidad debe estar disponible para el HTML de la base de datos, declararla con `@source inline("...")`.
3. Header: logo, navegación desde `config/site.php` (HOA, Services ▾ Lawn Service / Fertilization / Pest Control, Join the team, Contact Us), botón de llamada `tel:+19545147295`, menú móvil accesible (sin dependencias JS pesadas; Alpine solo si hace falta).
4. Footer desde `config/site.php`: servicios, compañía, teléfono, horario, dirección, licencia JB358897, redes, legales, aviso de SMS opt-out.
5. Página de prueba `/_styleguide` (solo en local/staging) que renderice todas las clases `fe-*`.
6. Logo y favicon: pedir archivos fuente al cliente (SVG).

## Archivos
`resources/css/app.css`, `resources/views/layouts/site.blade.php`, `resources/views/partials/header.blade.php`, `resources/views/partials/footer.blade.php`, `config/site.php`, `routes/web.php`.

## Criterios de aceptación
- [x] Todas las páginas sembradas se ven con la marca en móvil y escritorio (revisado en navegador a 375, 800, 1280 y 1366 px).
- [ ] Lighthouse móvil ≥ 90 en rendimiento y accesibilidad en la home sembrada. **Sin medir**: medir en staging (WP-08) o con Chrome local.
- [x] Ninguna petición a Google Fonts ni CDNs (`ThemeTest`).
- [x] `docs/designers/brief.md` coincide 1:1 con las clases implementadas (`DesignerBriefTest` lo comprueba en cada CI).
