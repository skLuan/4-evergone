# WP-08: Deploy en Hostinger con GitHub Actions

Ver ADR-0005.

## Staging (plan de Hostinger de The Lamb)
1. Crear el sitio en un subdominio de The Lamb; PHP = versión del Dockerfile; base MySQL; SSL.
2. Document root → `public/` del proyecto (en hosting compartido: carpeta del proyecto fuera de `public_html` y `public_html` apuntando a `public/`, o symlink).
3. Acceso SSH con una clave de deploy dedicada (privada en GitHub Secrets `STAGING_SSH_KEY`, host/usuario/ruta en `STAGING_*`).
4. `.env` de staging en el servidor (`APP_ENV=staging`, `APP_DEBUG=false`, mail real o Mailtrap, `FIELDROUTES_ENABLED=false`).
5. Cron cada minuto: `cd <ruta> && php artisan schedule:run >> /dev/null 2>&1`. En `routes/console.php`, programar `queue:work --stop-when-empty --max-time=50` cada minuto con `withoutOverlapping()`.
6. Protección: autenticación básica o `robots` bloqueado + `noindex`.

## Workflow `.github/workflows/deploy.yml`
- Disparadores: push a `staging` → environment `staging`; push a `main` → environment `production` (requiere aprobación).
- Pasos: checkout → PHP + Composer → `composer install --no-dev -o` → Node → `npm ci && npm run build` → `rsync` por SSH (excluir `.env`, `storage/`, `node_modules/`) → en el servidor: `php artisan migrate --force && php artisan optimize && php artisan filament:optimize && php artisan storage:link && php artisan queue:restart`.

## Email
- Elegir remitente (correo de Hostinger o servicio transaccional) con dirección en el dominio del cliente.
- SPF, DKIM y DMARC en el DNS (Squarespace Domains) **sin tocar** los registros de email existentes del cliente.

## Producción (plan del cliente)
- Mismo procedimiento con secrets `PRODUCTION_*`. Ver WP-11 para el cutover.

## Criterios de aceptación
- [ ] Push a `staging` despliega solo y el sitio responde.
- [ ] Un envío de formulario en staging llega por email en ≤ 2 minutos (cola por cron).
- [ ] Re-desplegar un commit anterior funciona (rollback probado).
