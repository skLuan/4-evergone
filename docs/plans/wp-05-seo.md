# WP-05: SEO técnico

Ver ADR-0006.

## Tareas
1. `<head>` en el layout: título (`meta_title` o `{title} | 4-Evergone`, nunca la marca dos veces), meta description, canonical, OG/Twitter, `noindex` si aplica.
2. JSON-LD global `LocalBusiness` + `PestControl` con datos de `config/site.php` (nombre, teléfono +1-954-514-7295, dirección, horario, área de servicio Palm Beach County, licencia, redes). Por página: `Service`, `BreadcrumbList`; `FAQPage` generado desde el bloque `faq`.
3. `GET /sitemap.xml` desde páginas publicadas e indexables; `GET /robots.txt` dinámico: `Disallow: /` fuera de producción.
4. Tabla `redirects` + `RedirectResource` en Filament + middleware `HandleRedirects` (antes de la ruta catch-all). Seeder con las redirecciones de `docs/migration/production-inventory.md`.
5. Caché de página pública por slug (invalidar al guardar la página o una redirección).
6. GA4 / GTM: IDs en `.env`, se cargan solo en producción.

## Notas de implementación (22 dic 2026)
- **`PestControl` no existe en schema.org.** Se usa `LocalBusiness` + `HomeAndConstructionBusiness` (`app/Support/StructuredData.php`).
- **Slugs:** al publicar una página con otro slug, la URL anterior redirige sola a la nueva (`Page::publish()`), sin cadenas ni ciclos.
- **Caché:** `app/Support/PageCache.php`. Se invalida al cambiar cualquier página o imagen. Las redirecciones no la necesitan: se resuelven antes. Apagada en local (`PAGE_CACHE`).
- **Para WP-06:** el HTML en caché es igual para todos, así que un formulario **no puede llevar `@csrf` ni errores de sesión** en la página.
- **FAQ:** el `FAQPage` sale solo del bloque `faq`, no de preguntas escritas en un bloque HTML.
- **Analítica:** si hay GTM, no se carga GA4 aparte (contaría doble); GA4 se configura dentro de GTM.

## Criterios de aceptación
- [x] Ninguna página sin título único ni meta description (test que recorre las páginas sembradas).
- [x] `/home` → 301 → `/`; `/hoas-and-community-1` → 301 → `/hoas-and-community`.
- [ ] JSON-LD válido en el Rich Results Test de Google (home y una página de servicio). **Sin hacer:** pegar el código fuente en la herramienta (staging bloquea robots, así que no sirve probar por URL).
- [x] Staging devuelve `Disallow: /` (test y servidor local con `APP_ENV=staging`; falta verlo en el staging real).
