# ADR-0022: En Hostinger el código vive fuera de `public_html` y se publica con enlaces

- **Estado:** Aceptado
- **Fecha:** 2026-12-23
- **Decide:** Lamb
- **Concreta:** ADR-0005 (deploy por SSH a Hostinger)

## Contexto

- Hostinger sirve los subdominios desde carpetas **dentro** de `public_html`. En el plan del cliente será `public_html/` para producción y `public_html/staging` para staging.
- Mientras se compra ese plan, staging se sirve desde `public_html/4-evergone` del hosting de The Lamb, compartido con otros sitios.
- Laravel solo debe exponer `public/`. Si el proyecto entero queda dentro de `public_html`, un error de configuración publica el `.env`.
- `skLuan/thelamb.studio-web` ya resolvió este caso y funciona en Hostinger: LiteSpeed sigue los enlaces simbólicos.

## Decisión

1. El código de cada entorno vive **fuera** de `public_html` (`DEPLOY_PATH`).
2. La carpeta que sirve el dominio (`DOCROOT`) sigue siendo real. En cada deploy, `scripts/hostinger/link-docroot.sh` enlaza dentro cada entrada de `public/` y copia el `.htaccess`.
3. El script conserva `staging`, `.well-known`, `cgi-bin` y lo que diga `DOCROOT_KEEP`. Lo demás lo mueve a `storage/app/docroot-backup/`; no borra archivos ajenos.
4. El script se niega a tocar un docroot que ya sirve otra app, porque el hosting de staging es compartido.
5. La app solo responde al dominio de su `APP_URL` (`trustHosts`). Sin eso, staging también respondería en `dominio-principal/carpeta`.

## Alternativas consideradas

| Opción | A favor | En contra |
|---|---|---|
| `public_html` como enlace a `public/` (como `luane.online`) | Lo más simple | Staging quedaría dentro del `public/` de producción y el deploy de producción lo borraría |
| Proyecto entero en `public_html` con `.htaccess` | Sin enlaces | Un fallo expone `.env`, `vendor/` y `storage/` |
| **Carpeta real con enlaces (elegida)** | Producción y staging conviven; ya probado en Hostinger | Un script propio que mantener |

## Consecuencias

- El mismo workflow sirve para el hosting de The Lamb y para el del cliente: solo cambian `DEPLOY_PATH`, `DOCROOT` y `APP_URL`.
- No se edita `public_html` a mano: el siguiente deploy lo aparta.
- Los deploys de **otros** sitios del mismo hosting pueden borrar nuestra carpeta. Ver "Staging provisional" en `docs/deploy.md`.
- Revisar si: Hostinger permite elegir el document root de un subdominio, o el sitio pasa a un VPS.
