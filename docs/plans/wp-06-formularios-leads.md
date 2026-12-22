# WP-06: Formularios y leads

Ver ADR-0004.

## Formularios
**Assessment / contacto** (`/contact` y bloque `form`): nombre, empresa/comunidad, rol (Board member, Property manager/CAM, Facilities, Other), email, teléfono, tipo de propiedad (HOA, Condo/COA, Commercial, Other), dirección o ciudad, servicios de interés (Pest, Lawn, Fertilization, Palm & ornamental), mensaje, consentimiento SMS (con el texto de opt-out STOP/HELP actual).

**Careers** (`/join-team`): rol (Field Technician, Field Supervisor, Account Manager, Sales, Back-Office Operations), nombre, email, teléfono, licencia de aplicador de pesticidas (**visible y requerida solo para Field Technician y Field Supervisor**), hoja de vida (PDF/DOC, máx. 5 MB, disco privado), mensaje.

## Tareas
1. Migraciones y modelos `Lead`, `JobApplication`.
2. Componentes Livewire (o controladores + Blade) con validación, honeypot, Cloudflare Turnstile (claves en `.env`) y `RateLimiter` por IP.
3. Guardar fuente: URL de origen y UTM (`utm_source`, `utm_medium`, `utm_campaign`, `gclid`, `fbclid`).
4. Jobs `SendLeadNotification` y `SendApplicationNotification` (destinatarios en `.env`), mails Markdown con la marca.
5. Filament: `LeadResource` (lista, filtros por estado/fecha/form, exportar CSV, estado: new / contacted / qualified / spam), `JobApplicationResource` (descarga segura del CV).
6. Página de gracias o mensaje inline + evento para GA4.

## Criterios de aceptación
- [ ] El lead queda en base aunque el SMTP falle (test con `Mail::fake()` y fallo simulado).
- [ ] El campo de licencia aparece y es obligatorio solo para los dos roles de campo (test).
- [ ] Mailpit recibe la notificación en local.
- [ ] El CV no es accesible por URL pública.

## Heredado de WP-03
- Bloque `form` (`App\Filament\Blocks\FormBlock`): elige assessment o careers y renderiza el formulario dentro de una página. Registrarlo en `BlockRegistry` y agregar su muestra en `BlocksTest`.
