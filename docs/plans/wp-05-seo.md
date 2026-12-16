# WP-05: SEO técnico

Ver ADR-0006.

## Tareas
1. `<head>` en el layout: título (`meta_title` o `{title} | 4-Evergone`, nunca la marca dos veces), meta description, canonical, OG/Twitter, `noindex` si aplica.
2. JSON-LD global `LocalBusiness` + `PestControl` con datos de `config/site.php` (nombre, teléfono +1-954-514-7295, dirección, horario, área de servicio Palm Beach County, licencia, redes). Por página: `Service`, `BreadcrumbList`; `FAQPage` generado desde el bloque `faq`.
3. `GET /sitemap.xml` desde páginas publicadas e indexables; `GET /robots.txt` dinámico: `Disallow: /` fuera de producción.
4. Tabla `redirects` + `RedirectResource` en Filament + middleware `HandleRedirects` (antes de la ruta catch-all). Seeder con las redirecciones de `docs/migration/production-inventory.md`.
5. Caché de página pública por slug (invalidar al guardar la página o una redirección).
6. GA4 / GTM: IDs en `.env`, se cargan solo en producción.

## Criterios de aceptación
- [ ] Ninguna página sin título único ni meta description (test que recorre las páginas sembradas).
- [ ] `/home` → 301 → `/`; `/hoas-and-community-1` → 301 → `/hoas-and-community`.
- [ ] JSON-LD válido en el Rich Results Test de Google (home y una página de servicio).
- [ ] Staging devuelve `Disallow: /`.
