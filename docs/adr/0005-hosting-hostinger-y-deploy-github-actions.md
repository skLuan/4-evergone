# ADR-0005: Hosting en Hostinger y deploy con GitHub Actions

- **Estado:** Aceptado (detalles de plan por confirmar); el punto 1 lo reemplaza ADR-0013: producción se publica con un tag `v*`
- **Fecha:** 2026-12-16
- **Decide:** Lamb

## Contexto

- Staging vive en el plan de Hostinger de The Lamb hasta que se compre el del cliente. Producción va en un plan de Hostinger a nombre del cliente.
- El dominio `4-evergone.com` está registrado en **Squarespace hasta 2030** y se queda ahí. En el cutover solo cambiamos sus registros DNS.
- Laravel necesita: PHP (misma versión que en local), Composer, MySQL/MariaDB, cron para el scheduler y un worker para la cola.

## Decisión

1. **Ramas:** `staging` → despliega a staging; `main` → despliega a producción (con aprobación manual del environment de GitHub).
2. **Pipeline (GitHub Actions):**
   - `ci`: `composer install`, `npm ci && npm run build`, `php artisan test`, `pint --test`.
   - `deploy`: compila assets en CI, sube por SSH con `rsync` (sin `vendor/` si el host tiene Composer; si no, se sube armado), luego en el servidor: `composer install --no-dev -o`, `php artisan migrate --force`, `optimize`, `filament:optimize`, `queue:restart`.
   - Claves SSH y `.env` de cada entorno en GitHub Secrets / en el servidor; nunca en el repo.
3. **Cola en hosting compartido:** cron cada minuto `php artisan schedule:run`; el scheduler ejecuta `queue:work --stop-when-empty --max-time=50`. Si el plan del cliente es Cloud/VPS, se cambia a un worker con supervisor.
4. **Cutover DNS** (WP-11): en Squarespace Domains, bajar TTL el día antes, apuntar A/CNAME a Hostinger y conservar **exactos** MX, SPF, DKIM y registros de verificación.
5. Cancelar el plan de sitio de Squarespace **antes del 9 de febrero de 2027**, sin cancelar el dominio.

## Alternativas consideradas

| Opción | A favor | En contra |
|---|---|---|
| Deploy manual por FTP | Nada que configurar | Lento, sin historial, propenso a errores |
| Laravel Forge / Ploi + VPS | Workers y deploys de primera | Costo extra y otro servidor que mantener |
| **GitHub Actions + SSH a Hostinger (elegida)** | Gratis, repetible, reversible | Cola limitada por cron en hosting compartido |

## Consecuencias

- Versión de PHP: fijar la misma en Docker local, CI y Hostinger (ver `compose.yaml` y `.github/workflows`).
- Revisar si: el volumen de leads o tareas en cola crece, o si el cron de Hostinger no es confiable (pasar a Cloud/VPS).
