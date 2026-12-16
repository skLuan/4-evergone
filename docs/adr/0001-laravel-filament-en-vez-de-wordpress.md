# ADR-0001: Laravel + Filament en vez de WordPress (y en vez de Statamic)

- **Estado:** Aceptado
- **Fecha:** 2026-12-16
- **Decide:** Lamb (The Lamb Studio)

## Contexto

- 4-evergone.com hoy corre en Squarespace. El plan del sitio se renueva el **9 de febrero de 2027**; el objetivo es salir antes, con go-live el **30 de enero de 2027**.
- Squarespace hace lento cada cambio (Code Blocks, títulos con la marca duplicada, sin control de redirecciones ni schema).
- El plan inicial (tarea de Notion "Migration to WordPress") era WordPress con tema y plugin propios.
- The Lamb ya tiene dos proyectos en Laravel/Filament y una app en Laravel/Breeze: el equipo trabaja más rápido en ese stack.
- El cliente usa **FieldRoutes** (software de control de plagas). Queremos enviar los leads del sitio a FieldRoutes por API: es trabajo de backend (colas, reintentos, logs).
- Queremos que diseñadores con sus agentes de IA puedan editar el contenido principal de cada página (HTML), con header y footer controlados por el tema.
- Es el sitio del cliente: se justifica **un solo panel de administración** para contenido, leads, integraciones y usuarios.

## Decisión

Construir el sitio como una aplicación **Laravel 13 + Filament** propia:

- Páginas públicas renderizadas con Blade (sin SPA).
- Filament en `/admin` como único panel: páginas, leads, redirecciones, usuarios y logs de integración.
- El contenido de las páginas vive en la base de datos como lista de bloques (ver ADR-0002).

## Alternativas consideradas

| Opción | A favor | En contra |
|---|---|---|
| WordPress + tema y plugin propios | Editor y SEO listos; cualquier desarrollador lo toma | Integración FieldRoutes dependería de wp-cron; dos mundos (PHP de WP + nuestro stack); menos experiencia del equipo |
| Statamic Core (gratis) | CMS completo sobre Laravel | Un solo usuario super admin, un solo formulario, sin borradores ni revisiones: no sirve para dar acceso a diseñadores |
| Statamic Pro | Roles, revisiones, Git | Licencia por sitio que no queremos asumir; dos paneles si además usamos Filament |
| **Laravel + Filament (elegida)** | Stack del equipo; un panel; colas nativas para FieldRoutes; sin licencias | Hay que construir lo que un CMS da hecho: SEO, redirecciones, borradores, versiones, preview |

## Consecuencias

- Más fácil: integración FieldRoutes, formularios a base de datos, despliegue con GitHub Actions, reutilizar piezas de los otros proyectos Filament.
- Más difícil: el CMS mínimo es nuestro (ver plan de trabajo WP-04 y WP-05). El argumento de venta "cualquier desarrollador puede tomarlo" es más débil que con WordPress; compensamos con documentación (este repo) y código estándar de Laravel.
- Revisar si: el cliente necesita un blog grande o edición muy frecuente por personas no técnicas, o si el costo de mantener el CMS propio supera al de una licencia.
