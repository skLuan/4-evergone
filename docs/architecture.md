# Arquitectura: sitio 4-evergone.com (Laravel + Filament)

Documento de diseño del sistema. Las decisiones con sus alternativas están en `docs/adr/`.

## 1. Requisitos

### Funcionales
1. Sitio público B2B (HOAs, condominios, propiedades comerciales y property managers en Palm Beach County) con las páginas actuales de producción y los mismos slugs.
2. Editor de páginas por bloques en `/admin`, con bloque HTML para diseñadores y bloques estructurados.
3. Formularios: evaluación de propiedad (contacto) y careers. Todo envío se guarda en base de datos, notifica por email y (si el cliente lo habilita) crea el lead en FieldRoutes.
4. SEO: campos por página, schema JSON-LD, sitemap, robots, redirecciones 301 administrables.
5. Roles: `admin` publica y administra; `designer` edita borradores.

### No funcionales
- **Tráfico bajo**: sitio local B2B. Estimado conservador < 20 000 visitas/mes y < 300 envíos de formulario/mes. No hay requisito de escalado horizontal.
- **Velocidad**: LCP < 2,5 s en móvil en las páginas principales. HTML renderizado en servidor, CSS mínimo, imágenes WebP con tamaño correcto.
- **Disponibilidad**: la de un hosting compartido/Cloud de Hostinger es suficiente. Lo crítico es **no perder leads** (ver §4).
- **Costo**: sin licencias de software; solo el plan de Hostinger del cliente.
- **Mantenibilidad**: código Laravel estándar, documentado, que otro equipo de Laravel pueda tomar.

### Restricciones
- Go-live: **30 de enero de 2027**. Límite duro: el plan de Squarespace se renueva el **9 de febrero de 2027**.
- Dominio registrado en Squarespace hasta 2030 (solo se cambia DNS).
- Equipo pequeño (The Lamb) + diseñadores externos con agentes de IA.
- Teléfono oficial en todo el sitio: **+1 954-514-7295** (`tel:+19545147295`).

## 2. Diseño de alto nivel

```
                    ┌──────────────────────────── Hostinger ─────────────────────────────┐
 Visitante ──HTTPS──▶  Laravel (Blade)                                                   │
                    │   ├─ Ruta pública /{slug}  ──▶ Page (published) ──▶ layout + bloques│
                    │   ├─ POST /forms/{form}    ──▶ Lead (DB) ──▶ cola ──┬─▶ Mail (SMTP)  │
                    │   │                                                  └─▶ FieldRoutes │──▶ API FieldRoutes
                    │   ├─ /sitemap.xml, /robots.txt                                       │
                    │   └─ Middleware de redirecciones (tabla redirects)                   │
 Equipo / diseña- ──▶  Filament /admin                                                   │
 dores              │   ├─ Pages (Builder de bloques, SEO, borrador/publicado)            │
                    │   ├─ Leads, Job applications, Integration logs                      │
                    │   └─ Redirects, Users/Roles                                          │
                    │  MySQL/MariaDB  ·  storage/ (medios públicos, CVs privados)          │
                    │  cron → schedule:run → queue:work --stop-when-empty                  │
                    │  código fuera de public_html; dentro solo enlaces a public/ (ADR-0022)│
                    └──────────────────────────────────────────────────────────────────────┘
 GitHub (código) ──Actions: build + rsync/SSH──▶ staging (push a staging) / producción (tag v* sobre main)
```

### Flujo de una página
1. Request `GET /lawn-service` → middleware de redirecciones (si hay match, 301).
2. `PageController@show` busca `Page` publicada por slug (`/` = slug `home`). 404 si no existe.
3. Renderiza `layouts/site.blade.php` (head SEO + header + footer del tema) y recorre `blocks`, incluyendo `blocks/<type>.blade.php`.
4. El HTML queda en caché por slug (`PageCache`) hasta que cambia una página o una imagen. Es igual para todos los visitantes: nada de CSRF ni datos de sesión en las páginas.

### Flujo de un lead
```
POST /forms/assessment
  └─ validar + honeypot + Turnstile + rate limit
      └─ INSERT leads (status = received)            ← el lead ya está seguro
          ├─ dispatch SendLeadNotification            (reintentos 3)
          └─ dispatch SyncLeadToFieldRoutes           (reintentos 5, backoff 1m/5m/15m/1h/6h)
                ├─ ok   → leads.fieldroutes_id, fieldroutes_synced_at
                └─ fail → integration_logs + aviso en Filament (acción "Reintentar")
```

## 3. Modelo de datos

```
users            id, name, email, password, role (admin|designer), timestamps
pages            id, title, slug UNIQUE, status (draft|published), blocks JSON,
                 draft JSON (cambios sin publicar, ADR-0014),
                 meta_title, meta_description, og_image, canonical_url, noindex bool,
                 schema_type, published_at, timestamps
page_versions    id, page_id FK, user_id FK, event, blocks JSON, meta JSON, created_at (WP-04)
media            id, disk, path, filename, mime_type, size, width, height, alt, caption,
                 variants JSON, uploaded_by FK, timestamps                            (WP-03, ADR-0012)
redirects        id, from_path UNIQUE, to_path, status_code (301|302), hits, timestamps (WP-05)
leads            id, form (assessment|contact), name, email, phone, company,
                 property_type, property_address, city, message, source_url,
                 utm JSON, status, fieldroutes_id, fieldroutes_synced_at, timestamps   (WP-06)
job_applications id, role, name, email, phone, applicator_license, resume_path,
                 message, timestamps                                                    (WP-06)
integration_logs id, loggable (morph), integration, direction, status, request JSON,
                 response JSON, error, created_at                                       (WP-07)
```

Formato de `pages.blocks`:
```json
[
  { "type": "hero", "data": { "eyebrow": "...", "heading": "...", "subheading": "...", "cta_label": "...", "cta_url": "/contact" } },
  { "type": "hero", "data": { "format": "html", "html": "<section>...<h1>...</h1></section>" } },
  { "type": "html", "data": { "html": "<section class=\"fe-section\">...</section>" } }
]
```

## 4. Confiabilidad
- **Leads**: se guardan antes de cualquier efecto externo; email y FieldRoutes van por cola con reintentos. Si la cola se detiene, los leads siguen en la base y visibles en el admin.
- **Cola en hosting compartido**: cron cada minuto → `schedule:run` → `queue:work --stop-when-empty --max-time=50`. Latencia máxima de un email ≈ 1 minuto: aceptable.
- **Backups**: backups diarios de Hostinger + `mysqldump` semanal descargado (WP-08).
- **Deploy reversible**: cada release es un tag `v*`; volver atrás = re-desplegar el tag anterior. El rollback no revierte migraciones: deben ser compatibles con la versión anterior del código. Ver `docs/deploy.md` y ADR-0013.

## 5. Monitoreo
- Logs de Laravel (`storage/logs`) con canal diario.
- `integration_logs` para cada llamada a FieldRoutes.
- Aviso en el dashboard de Filament: leads sin sincronizar > 1 h, jobs fallidos (`failed_jobs`).
- Externo: Search Console (404, cobertura), un monitor de uptime gratuito sobre `/` y `/up`.

## 6. Trade-offs principales
| Decisión | Ganamos | Pagamos |
|---|---|---|
| CMS propio sobre Filament | Un panel, sin licencias, control total | Construir SEO, versiones y preview |
| Contenido en DB | Deploys sin conflictos con ediciones | Historial depende de `page_versions` y backups, no de Git |
| HTML, CSS y JS libres por sección | Independencia y velocidad de migración | Mantener librería de clases, preview aislado y revisión al publicar |
| Hosting compartido | Barato, ya conocido | Cola por cron; sin workers persistentes |

## 7. Qué revisar cuando crezca
- Más de ~1 000 leads/mes o integraciones adicionales → plan Cloud/VPS con worker permanente.
- Blog o páginas de ubicación en volumen → modelos propios (`Location`, `Post`) en vez de `Page`.
- Pipeline Figma → deploy → generador de bloques con el mismo formato JSON.
- El JS de una sección (ADR-0015) que se repita → patrón interactivo del sistema de diseño (ADR-0016).
