# Roadmap: migración de 4-evergone.com a Laravel + Filament

**Go-live:** viernes 30 de enero de 2027 · **Límite duro:** el plan de Squarespace se renueva el 9 de febrero de 2027.

El trabajo está partido en **paquetes de trabajo (WP)** del tamaño de una sesión de Claude Code (o de un día de trabajo). Cada WP tiene su archivo en `docs/plans/wp-XX-*.md` con alcance, archivos a tocar y criterios de aceptación. **Orden recomendado = orden de la tabla.** Actualiza la columna *Estado* al cerrar cada sesión.

| WP | Paquete | Depende de | Fecha objetivo | Estado |
|---|---|---|---|---|
| 00 | Bootstrap: Laravel 13 + Filament, Docker, modelo Page, páginas sembradas, docs | — | 16 dic | ✅ Hecho |
| 01 | Entorno local verificado en Windows + repo en GitHub + CI | 00 | 19 dic | ✅ Hecho (falta proteger `main`) |
| 02 | Tema: tokens de marca, layout, header/footer, librería `fe-*` | 01 | 23 dic | ✅ En `staging`; falta Lighthouse y logo |
| 03 | Librería de bloques + saneamiento del bloque HTML | 02 | 30 dic | ✅ En `staging`; bloque `form` pasa a WP-06 |
| 04 | Admin: roles, borradores/publicación, versiones, preview | 03 | 6 ene | ✅ En `develop`; falta pasar a `staging` |
| 05 | SEO: campos, títulos, JSON-LD, sitemap, robots, redirecciones | 04 | 9 ene | ✅ En `develop`; falta el Rich Results Test y pasar a `staging` |
| 06 | Formularios y leads (assessment + careers), email, anti-spam | 02 | 9 ene | ⬜ |
| 07 | Integración FieldRoutes (cola, reintentos, logs) | 06 + credenciales del cliente | 16 ene | ⬜ bloqueado |
| 08 | Deploy: Hostinger staging, GitHub Actions, cron/cola, SMTP + DNS de email | 01 | 23 dic (staging) / 16 ene (prod) | 🟡 Workflows, enlace a `public_html` y cola listos; falta mergear skLuan/PersonalLaravelWepPage#17 (protege la carpeta en `luane.online`), secrets y email |
| 09 | Migración de contenido (export XML Squarespace, medios, correcciones de auditoría) | 03, 05 | 16 ene | ⬜ |
| 10 | QA en staging + aprobación del cliente | 05–09 | 23 ene | ⬜ |
| 11 | Go-live: producción en Hostinger del cliente + cutover DNS | 10 | 30 ene | ⬜ |
| 12 | Post-lanzamiento + cancelar plan de Squarespace (no el dominio) | 11 | antes del 9 feb | ⬜ |

## Pendientes del cliente (bloquean trabajo)
- [ ] OK para avanzar y comprar el hosting a su nombre (WP-08, WP-11).
- [ ] Acceso a la cuenta de Squarespace (DNS del dominio y export XML) (WP-09, WP-11).
- [ ] Confirmar acceso a la API de FieldRoutes y credenciales; qué objeto crear por lead (WP-07).
- [ ] Confirmar horario del sábado y si la página de Termites se conserva.
- [ ] Logo en SVG y favicon (WP-02). Mientras tanto el header muestra la marca como texto.

## Decisiones abiertas (ADR en estado Propuesto)
- ADR-0008 `vendor/` en volumen de Docker · ADR-0010 front-end sin framework JS · ADR-0011 saneamiento con `symfony/html-sanitizer` · ADR-0012 biblioteca de medios propia · ADR-0014 cambios pendientes en páginas publicadas. Todas ya están implementadas; falta que Lamb las acepte o las cambie.
- **Visibilidad del repo:** en GitHub está **público**, aunque WP-01 lo planeaba privado. Público: Actions con runners estándar no gasta minutos y las reglas de rama son gratis, pero cualquiera lee el código y los docs. Privado: se pagan minutos y los rulesets/environments dependen del plan de GitHub. Decide Lamb.

## Gestión
- Tablero: Notion → The Lamb Studio → Projects and roadmaps → Tasks → vista "4-evergone", tarea "Migration to WordPress — Squarespace → Hostinger". **Esa tarea todavía describe WordPress**: actualizarla al stack de ADR-0001.
- Bitácora de sesiones: `docs/journal.md`.
- Prompts listos para cada sesión: `docs/plans/next-session.md`.
