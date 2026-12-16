# ADR-0004: Formularios → base de datos → email + FieldRoutes por cola

- **Estado:** Aceptado (FieldRoutes pendiente de credenciales del cliente)
- **Fecha:** 2026-12-16
- **Decide:** Lamb

## Contexto

- El sitio necesita: formulario de evaluación de propiedad (contacto) y formulario de careers (con campo de licencia de aplicador que solo aparece para Field Technician / Field Supervisor, y hoja de vida adjunta).
- Hoy en Squarespace no queda registro propio de los leads.
- El cliente usa **FieldRoutes**. Su API existe, pero los términos y credenciales no son públicos: hay que pedirlos al cliente o a su cuenta de FieldRoutes.

## Decisión

1. Cada envío se guarda primero en la tabla `leads` (o `job_applications` para careers) **antes** de cualquier efecto externo. Un lead nunca se pierde por un fallo de email o de API.
2. Después se despachan jobs en cola, independientes entre sí:
   - `SendLeadNotification`: email al equipo del cliente + confirmación al remitente (SMTP autenticado del dominio; SPF/DKIM/DMARC en WP-08).
   - `SyncLeadToFieldRoutes`: crea el cliente/lead en FieldRoutes. Reintentos con backoff, idempotencia por `leads.fieldroutes_id`, cada intento queda en `integration_logs`.
3. Filament muestra leads, estado de sincronización y una acción "Reintentar envío a FieldRoutes".
4. Anti-spam: honeypot + Cloudflare Turnstile + rate limiting por IP.
5. Hojas de vida en disco privado (`storage/app/private`), descargables solo desde el admin.

## Alternativas consideradas

| Opción | A favor | En contra |
|---|---|---|
| Enviar a FieldRoutes en el request | Simple | Si la API falla, el usuario ve un error o el lead se pierde |
| Zapier/Make | Sin código | Costo mensual, otra cuenta que mantener, menos control |
| **DB primero + jobs en cola (elegida)** | Ningún lead se pierde; reintentos y trazabilidad | Necesita worker de cola en Hostinger (ver ADR-0005) |

## Consecuencias

- La integración con FieldRoutes está aislada en `App\Services\FieldRoutes\*`: si el cliente cambia de CRM, se reemplaza solo esa pieza.
- Pendiente: confirmar con el cliente que su cuenta tiene acceso a la API y qué objeto debe crear un lead web (cliente nuevo en etapa de lead / suscripción).
