# ADR-0006: SEO y preservación de URLs en la migración

- **Estado:** Aceptado
- **Fecha:** 2026-12-16
- **Decide:** Lamb

## Contexto

- El sitio actual tiene URLs indexadas (ver `docs/migration/production-inventory.md`) y una auditoría SEO abierta (tarea de Notion "SEO audit fixes — Nov 10, 2026 site crawl").
- En Squarespace la home vive en `/home`, hay un duplicado indexable (`/hoas-and-community-1`), los títulos repiten la marca y no hay schema.

## Decisión

1. **Mismos slugs** que producción para todas las páginas que se conservan (`/lawn-service`, `/fertilization`, `/pest-control`, `/hoas-and-community`, `/about`, `/contact`, `/join-team`, `/privacy-policy`, `/terms-conditions`).
2. La home se sirve en `/`. Redirección 301 `/home` → `/` y `/hoas-and-community-1` → `/hoas-and-community`.
3. Tabla `redirects` administrable desde Filament + middleware que la aplica antes de resolver páginas (WP-05). Se carga con el mapa completo del inventario de Squarespace.
4. Cada página tiene campos SEO propios. Formato de título: `{meta_title}` si existe; si no, `{title} | 4-Evergone`. **Nunca** la marca dos veces.
5. Schema JSON-LD global `LocalBusiness`/`PestControl` (dirección, teléfono oficial +1 954-514-7295, horario, licencia) y por página `Service`, `FAQPage`, `BreadcrumbList`. *Nota de WP-05: schema.org no tiene el tipo `PestControl`; se usa `HomeAndConstructionBusiness`, subtipo de `LocalBusiness`.*
6. `sitemap.xml` generado desde las páginas publicadas y no `noindex`; `robots.txt` bloquea todo en staging.
7. Las correcciones pendientes de la auditoría se hacen en el sitio nuevo, no en Squarespace.

## Consecuencias

- Hay que mantener el mapa de redirecciones como parte de la migración (WP-09).
- Revisar después del go-live con Search Console: 404, cobertura y Core Web Vitals.
