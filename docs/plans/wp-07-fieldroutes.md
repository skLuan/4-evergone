# WP-07: Integración con FieldRoutes

**Bloqueado** hasta tener credenciales de API del cliente. Ver ADR-0004.

## Antes de programar (con el cliente)
- [ ] ¿Su cuenta de FieldRoutes tiene acceso a la API? Pedir credenciales de API (clave y token de autenticación) a su administrador de FieldRoutes o a su account manager.
- [ ] ¿Qué debe crear un lead web? Opciones: cliente nuevo marcado como lead, o cliente + suscripción en etapa de lead. ¿En qué oficina/región? ¿Qué "source" o referido usar para medir la web?
- [ ] ¿Existe un entorno de pruebas o hay que probar con un registro marcado y borrarlo después?
- [ ] Documentación oficial de la API: pedir acceso y guardar en `docs/integrations/fieldroutes.md` lo que apliquemos (endpoints, campos, límites).

## Tareas
1. `config/services.php` → `fieldroutes` (base URL, credenciales desde `.env`, office id).
2. `App\Services\FieldRoutes\FieldRoutesClient` con el cliente HTTP de Laravel: timeouts, reintentos de red, log de request/response (sin datos sensibles) en `integration_logs`.
3. `App\Services\FieldRoutes\LeadMapper`: `Lead` → payload de FieldRoutes (nombre, empresa, email, teléfono, dirección, notas con servicios de interés y URL de origen).
4. Job `SyncLeadToFieldRoutes`: `$tries = 5`, `backoff = [60, 300, 900, 3600, 21600]`, idempotente (si `fieldroutes_id` existe, no crea otro; antes de crear, buscar cliente por email/teléfono).
5. Filament: columna de estado de sincronización, acción "Reintentar", widget "Leads sin sincronizar".
6. Feature flag `FIELDROUTES_ENABLED` para activarlo solo en producción cuando el cliente apruebe.

## Criterios de aceptación
- [ ] Tests con `Http::fake()` para éxito, error 4xx (no reintenta), error 5xx/timeout (reintenta) y duplicado.
- [ ] Un lead de prueba aparece en FieldRoutes y su id queda en `leads.fieldroutes_id`.
