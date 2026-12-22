# WP-08: Deploy en Hostinger con GitHub Actions

Ver ADR-0005, ADR-0013 y la guía `docs/deploy.md` (escrita; falta probarla contra un servidor real).

## Staging (plan de Hostinger de The Lamb)
1. Crear el sitio en un subdominio de The Lamb; PHP = versión del Dockerfile; base MySQL; SSL.
2. Document root → `public/` del proyecto (en hosting compartido: carpeta del proyecto fuera de `public_html` y `public_html` apuntando a `public/`, o symlink).
3. Acceso SSH con una clave de deploy dedicada (privada en el secret `SSH_KEY` del environment `staging`; la lista completa está en `docs/deploy.md`).
4. `.env` de staging en el servidor (`APP_ENV=staging`, `APP_DEBUG=false`, mail real o Mailtrap, `FIELDROUTES_ENABLED=false`).
5. Cron cada minuto: `cd <ruta> && php artisan schedule:run >> /dev/null 2>&1`. En `routes/console.php`, programar `queue:work --stop-when-empty --max-time=50` cada minuto con `withoutOverlapping()`.
6. Protección: autenticación básica o `robots` bloqueado + `noindex`.

## Workflow `.github/workflows/deploy.yml`
- **Escrito, sin probar contra un servidor.** Apagado hasta definir `STAGING_DEPLOY_ENABLED` / `PRODUCTION_DEPLOY_ENABLED`.
- Disparadores: push a `staging` → environment `staging`; tag `vX.Y.Z` sobre `main` → environment `production` (ADR-0013).
- Pasos: checkout → PHP + Composer → `composer install --no-dev -o` → Node → `npm ci && npm run build` → `rsync` por SSH (excluir `.env`, `storage/`, `public/storage`, `node_modules/`) → en el servidor: `migrate --force`, `optimize`, `filament:optimize`, `queue:restart`, con el sitio en mantenimiento.

## Email
- Elegir remitente (correo de Hostinger o servicio transaccional) con dirección en el dominio del cliente.
- SPF, DKIM y DMARC en el DNS (Squarespace Domains) **sin tocar** los registros de email existentes del cliente.

## Producción (plan del cliente)
- Mismo procedimiento con el environment `production` (mismos nombres de secrets). Ver WP-11 para el cutover.

## Criterios de aceptación
- [ ] Rulesets de `main`, `staging` y tags `v*`, y environments creados en GitHub (`docs/deploy.md`).
- [ ] Push a `staging` despliega solo y el sitio responde.
- [ ] Un envío de formulario en staging llega por email en ≤ 2 minutos (cola por cron).
- [ ] Re-desplegar un commit anterior funciona (rollback probado).
