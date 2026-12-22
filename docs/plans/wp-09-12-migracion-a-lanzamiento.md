# WP-09 a WP-12: Migración de contenido, QA, go-live y cierre

## WP-09: Migración de contenido (objetivo 16 ene)
- Exportar el contenido de Squarespace (XML) y descargar todas las imágenes.
- Congelar ediciones en Squarespace desde que empieza la migración.
- Rearmar cada página con bloques usando el **texto exacto** del export (las páginas sembradas son borradores parafraseados).
- Aplicar las correcciones de `docs/migration/production-inventory.md` y de la tarea de Notion "SEO audit fixes — Nov 10, 2026 site crawl": "xx-xx%", typos, Boca Raton → WPB/Palm Beach County, área de servicio sin Broward, H1 únicos, alt text.
- Imágenes → WebP, tamaños responsivos, `alt` descriptivo.
- Cargar el mapa completo de redirecciones.
- Aquí los diseñadores pueden ayudar con bloques HTML (rol `designer`, ver `docs/designers/brief.md`).

## WP-10: QA en staging + aprobación (objetivo 23 ene)
- Formularios de punta a punta (base, email, FieldRoutes si está activo).
- Móvil (iOS Safari, Android Chrome) y escritorio.
- Lighthouse / Core Web Vitals en home, HOA, lawn, pest control, contact.
- Todos los `tel:` = `tel:+19545147295`; todas las redirecciones.
- Accesibilidad básica: contraste, encabezados, labels, teclado.
- Recorrido con el cliente y aprobación por escrito.

## WP-11: Go-live (objetivo 30 ene)
- Publicar `v1.0.0`: PR `staging` → `main` y tag sobre `main` (`docs/deploy.md`), en el Hostinger del cliente; migrar base y medios desde staging.
- En Squarespace Domains: bajar el TTL el día anterior; apuntar A/CNAME a Hostinger; **conservar exactos** MX, SPF, DKIM y verificaciones.
- SSL activo, redirección HTTPS, www y sin www.
- `robots.txt` de producción; enviar sitemap a Search Console; GA4 activo.
- Enviar un lead de prueba en el sitio en vivo.

## WP-12: Post-lanzamiento (antes del 9 feb)
- Vigilar 404, errores de rastreo y entrega de formularios 1–2 semanas.
- Export final de Squarespace guardado como respaldo.
- **Cancelar el plan de sitio de Squarespace antes del 9 de febrero de 2027**, conservando el dominio (registrado hasta 2030). Verificar después que el DNS sigue apuntando a Hostinger.
- Informe corto al cliente: velocidad antes/después, leads capturados.
