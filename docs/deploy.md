# Guía de deploy: staging y producción

Decisiones detrás de esta guía: [ADR-0005](adr/0005-hosting-hostinger-y-deploy-github-actions.md) (hosting), [ADR-0022](adr/0022-codigo-fuera-de-public-html.md) (carpetas en el servidor), [ADR-0009](adr/0009-ci-solo-al-pasar-a-produccion.md) (CI) y [ADR-0013](adr/0013-produccion-por-tag.md) (ramas y tag).

> **Estado (22 dic 2026):** los workflows están escritos, pero el deploy está **apagado** hasta completar la [configuración única](#configuración-única). Nunca se ha ejecutado contra un servidor real: el primer deploy a staging es parte de WP-08.

## El flujo

```
rama de trabajo ──▶ develop ──▶ staging ──PR──▶ main ──tag vX.Y.Z──▶ producción
  tests + Pint        │            │              │
  en local            sin Actions  deploy a       CI: tests + Pint
                                   staging
```

| Qué haces | Qué corre en GitHub Actions |
|---|---|
| Push o PR a `develop` | Nada |
| Push a `staging` (merge de `develop`) | `Deploy` → staging, **sin tests** |
| PR de `staging` a `main` | `CI`: comprueba que venga de `staging`, Pint y tests |
| Merge a `main` | Nada: **no publica** |
| Push de un tag `vX.Y.Z` que esté en `main` | `Deploy` → producción, sin repetir los tests |
| *Run workflow* en `Deploy` | Despliega la ref elegida: `staging`, o un tag (rollback) |

Reglas:

- Todo el trabajo sale de `develop` y vuelve a `develop`.
- `staging` solo recibe `develop`; `main` solo recibe `staging`. El CI falla si el PR a `main` viene de otra rama.
- Los tests se corren **en local, con Docker**, antes de cada push. El CI es la última barrera, no la del día a día.

## Desplegar a staging

1. Crea la rama desde `develop`:

   ```bash
   git switch develop && git pull
   git switch -c wp-XX-tema
   ```

2. Al terminar, tests y Pint en verde en local:

   ```bash
   docker compose exec app php artisan test
   docker compose exec app vendor/bin/pint --test
   ```

3. Lleva la rama a `develop` (PR o merge) y vuelve a correr los tests si `develop` tenía cambios de otros.
4. Pasa `develop` a `staging`. El push dispara el deploy:

   ```bash
   git switch staging && git pull
   git merge --no-ff develop
   git push origin staging
   ```

5. Sigue el run en la pestaña **Actions** (o con `gh run watch`) y revisa el sitio de staging.

## Desplegar a producción

### 1. Antes
- [ ] Lo que se publica está probado en staging (y aprobado por el cliente si cambia algo visible).
- [ ] Tests y Pint en verde en local.
- [ ] ¿Hay migraciones nuevas? Deben ser compatibles con la versión anterior del código (ver [Rollback](#rollback)).
- [ ] ¿Hay variables nuevas en `.env.example`? Agrégalas al `.env` del servidor antes de publicar.

### 2. PR de release
```bash
gh pr create --base main --head staging --title "Release v1.2.0"
```

Espera el check `tests` en verde y mergea con **"Create a merge commit"**. No uses *squash* ni *rebase*: `main` y `staging` dejarían de compartir historial y el siguiente release traería conflictos.

El merge no publica nada todavía.

### 3. Backup
Si hay migraciones nuevas, haz un respaldo de la base justo antes del tag, por SSH en el servidor (pide la contraseña):

```bash
mkdir -p ~/backups
mysqldump --single-transaction -u USUARIO -p BASE | gzip > ~/backups/pre-v1.2.0.sql.gz
```

### 4. Tag
```bash
git fetch origin
git tag -a v1.2.0 origin/main -m "v1.2.0: resumen de lo que cambia"
git push origin v1.2.0
```

Este push **es** la aprobación: publica en producción. El workflow rechaza los tags que no tengan la forma `vX.Y.Z` o cuyo commit no esté en `main`.

### 5. Después
- [ ] El run de `Deploy` terminó en verde (incluye peticiones a `/up` y `/admin/login`).
- [ ] Home, una página interior y `/admin` cargan.
- [ ] Si el release toca formularios: enviar un lead de prueba y comprobar que llega el email.

El sitio muestra la página de mantenimiento mientras se suben los archivos y corren las migraciones.

## Versiones

| Cambio | Ejemplo |
|---|---|
| Antes del go-live | `v0.1.0`, `v0.2.0`… |
| Go-live (WP-11) | `v1.0.0` |
| Funcionalidad nueva | `v1.1.0` |
| Corrección | `v1.1.1` |

Un tag publicado **no se mueve, no se borra y no se reutiliza**. Si salió mal, se publica el siguiente número.

## Rollback

Vuelve a desplegar el último tag bueno:

```bash
gh workflow run deploy.yml --ref v1.1.0
```

O en la web: **Actions → Deploy → Run workflow → Tags → v1.1.0**.

- **Vuelve el código, no la base.** Las migraciones del release fallido siguen aplicadas y el contenido no cambia. Por eso las migraciones no deben romper la versión anterior: primero se agrega la columna y, en un release posterior, se borra la vieja.
- Restaurar el backup borra todo lo que entró después, **incluidos los leads**. Es el último recurso.
- En staging: `git revert` en `develop` y volver a pasarlo a `staging`.

## Apagar el JS de las secciones

Si el script de una sección rompe el sitio o parece malicioso:

- **Una sección:** en el editor de la página, *Turn off this section's script* y publicar.
- **Todas, por SSH:** `SECTION_JS_ENABLED=false` en el `.env` del servidor y después `php artisan optimize`. La caché de páginas lo tiene en cuenta: no hace falta limpiarla.

El contenido sigue visible. Para volver, `true` y los mismos comandos.

## Arreglo urgente

1. Si producción está rota, primero el [rollback](#rollback).
2. Arregla en una rama desde `develop` y sigue el camino normal: `develop` → `staging` → PR a `main` → tag nuevo.

No hay atajo directo a `main`. Si `develop` o `staging` tienen trabajo sin terminar, ese trabajo saldría con el arreglo; por eso a `staging` solo pasa lo que se puede publicar.

## Si un deploy falla

| Falló en | Estado del sitio | Qué hacer |
|---|---|---|
| `Check ref`, Composer, assets, `Check settings`, `Unpack and check the build` | Sin cambios | Corregir y repetir |
| `Check SSH connection` | Sin cambios | El error dice en qué red cayó el runner. Si es Amazon, *Re-run failed jobs*; si no, revisar los secrets `SSH_*` y el SSH en hPanel |
| `Upload files` | En mantenimiento, archivos a medias | *Re-run failed jobs*; repetir la subida es seguro |
| `Migrate, cache and go live` | En mantenimiento, código nuevo | Leer el error en el run. Corregir y repetir, o rollback. Si dice *Refusing to touch it*, `DOCROOT` apunta a otro sitio |
| `Health check` | Publicado, pero `/up` o `/admin/login` no responden bien | Revisar `storage/logs` en el servidor; rollback si está caído |

El sitio se queda en mantenimiento a propósito: es preferible a servir código nuevo con una base a medio migrar. Un rollback también lo saca de mantenimiento. A mano, por SSH: `php artisan up`.

## Configuración única

### GitHub

**Ramas** (*Settings → Rules → Rulesets*)

| Ruleset | Aplica a | Reglas |
|---|---|---|
| `main` | rama `main` | *Restrict deletions*, *Block force pushes*, *Require a pull request* (0 aprobaciones, solo *Merge*), *Require status checks*: `tests` |
| `staging` | rama `staging` | *Restrict deletions*, *Block force pushes* |
| `releases` | tags `v*` | *Restrict deletions*, *Restrict updates*, *Block force pushes* |

No actives *Require branches to be up to date* en `main`: el merge commit de cada release no está en `staging` y pediría sincronizar siempre.

Sin el ruleset de `main`, el CI avisa en rojo pero **no impide** mergear ni empujar directo.

**Environments** (*Settings → Environments*)

| Environment | *Deployment branches and tags* |
|---|---|
| `staging` | solo la rama `staging` |
| `production` | solo tags `v*` (revisor obligatorio: opcional) |

**Secrets y variables**, con los mismos nombres en cada environment:

| Nombre | Tipo | Valor |
|---|---|---|
| `SSH_HOST`, `SSH_PORT`, `SSH_USER` | secret | Los del panel de Hostinger (*Advanced → SSH Access*) |
| `SSH_KEY` | secret | Clave privada de deploy, sin passphrase |
| `SSH_KNOWN_HOSTS` | secret | Salida de `ssh-keyscan -p PUERTO HOST` |
| `DEPLOY_PATH` | secret | Ruta absoluta del proyecto en el servidor (la carpeta que contiene `artisan`) |
| `DOCROOT` | variable | Ruta absoluta de la carpeta que sirve el dominio, dentro de `public_html` |
| `APP_URL` | variable | URL del sitio, sin `/` final |
| `DOCROOT_KEEP` | variable, opcional | Más carpetas del docroot a conservar, separadas por espacios. `staging`, `.well-known` y `cgi-bin` siempre se conservan |
| `PHP_BIN` | variable, opcional | Ruta del PHP 8.4 si `php` en el servidor es otra versión |

Una variable cargada como secret llega vacía al workflow, y al revés: respeta la columna *Tipo*.

**Interruptores**, variables **del repositorio** (*Settings → Secrets and variables → Actions → Variables*): `STAGING_DEPLOY_ENABLED` y `PRODUCTION_DEPLOY_ENABLED`. Con `true` se enciende el deploy; sin ella, el job se omite. Enciéndelas al final, con el servidor listo.

Genera una clave distinta para cada entorno, fuera del repo, y guarda la huella del servidor tras compararla con la que veas al conectarte por primera vez:

```bash
ssh-keygen -t ed25519 -N "" -C "deploy-staging" -f ~/.ssh/evergone_staging
```

La pública (`.pub`) va en Hostinger; la privada, en `SSH_KEY`.

### Hostinger

El código va **fuera** de `public_html`; lo que sirve el dominio son enlaces a `public/` ([ADR-0022](adr/0022-codigo-fuera-de-public-html.md)). El deploy los crea, no hay que hacerlos a mano:

```
~/domains/4-evergone.com/
├── production/               código, .env y storage/ de producción   ← DEPLOY_PATH
├── staging/                  código, .env y storage/ de staging      ← DEPLOY_PATH
└── public_html/              la sirve 4-evergone.com                 ← DOCROOT de producción
    ├── index.php             → production/public/index.php
    ├── build/, storage/…     → production/public/…
    ├── .htaccess             copia gestionada por el deploy
    └── staging/              la sirve staging.4-evergone.com         ← DOCROOT de staging
        └── index.php …       → staging/public/…
```

| | `DEPLOY_PATH` (secret) | `DOCROOT` (variable) |
|---|---|---|
| Staging provisional | `/home/USUARIO/domains/luane.online/4-evergone-staging` | `/home/USUARIO/domains/luane.online/public_html/4-evergone` |
| Staging en el plan del cliente | `/home/USUARIO/domains/4-evergone.com/staging` | `/home/USUARIO/domains/4-evergone.com/public_html/staging` |
| Producción | `/home/USUARIO/domains/4-evergone.com/production` | `/home/USUARIO/domains/4-evergone.com/public_html` |

`USUARIO` y las rutas se confirman por SSH con `pwd` y `ls -la ~/domains/*/`. El script se niega a tocar un docroot que ya sirve otra app, y lo que encuentra dentro (la página "Próximamente") lo mueve a `storage/app/docroot-backup/`.

#### Staging provisional en `luane.online`

> ⚠️ **Antes del primer deploy hay que mergear [skLuan/PersonalLaravelWepPage#17](https://github.com/skLuan/PersonalLaravelWepPage/pull/17).** En `luane.online`, `public_html` es un enlace al `public/` de esa app, así que nuestra carpeta queda dentro de ella. Su workflow sube con `rsync --delete` y **borraría `public/4-evergone` en su siguiente deploy**. Ese PR agrega `4-evergone` a `HOSTED_SITES`, la lista de carpetas que su deploy no toca. Para que proteja, el PR tiene que estar en `main` de ese repo.
>
> Si ya pasó, volver a correr nuestro `Deploy` recrea los enlaces. El código, la base y los medios no se pierden: están fuera de esa carpeta.

Si en su lugar se usa `thelamb.studio`, el riesgo es el mismo en su deploy de producción: hay que agregar `4-evergone` a su variable `HOSTINGER_DOCROOT_KEEP`.

Al pasar al plan del cliente: cambiar en el environment `staging` los secrets de SSH, `DEPLOY_PATH`, `DOCROOT` y `APP_URL`, y copiar la base y `storage/app`.

#### Pasos

*Por verificar en WP-08: los pasos marcados con (✱) no se han probado con este proyecto.*

1. Crear el subdominio, la base MySQL (una por entorno) y el SSL. PHP **8.4**, con `intl`, `zip`, `gd`, `bcmath`, `exif` y `pdo_mysql`.
2. Activar SSH y agregar la clave pública de deploy en hPanel.
3. **Runner del deploy.** Hostinger descarta el SSH que viene de AWS, y GitHub reparte los runners normales (`ubuntu-latest`) entre Azure y AWS al azar: así fallaron deploys de `luane.online` en diciembre de 2026. Por eso `deploy.yml` tiene dos jobs: `build` corre en cualquiera y `deploy`, el único que usa SSH, en `ubuntu-slim`. GitHub no garantiza que `ubuntu-slim` siga siempre en Azure; si algún día falla, el paso `Check SSH connection` lo dice.
4. Crear la carpeta de `DEPLOY_PATH` con `mkdir -p`. No crear ni enlazar nada en `public_html`.
5. Comprobar por SSH `php -v`, `rsync --version` y `mysqldump --version`. Si `php` no es 8.4, definir `PHP_BIN` = `/opt/alt/php84/usr/bin/php` (es la que usa `luane.online`).
6. Crear el `.env` en la carpeta del proyecto a partir de `.env.example`, con `chmod 600`. El deploy se niega a correr si no existe, si `APP_KEY` está vacía o si `APP_DEBUG` es `true`. Las contraseñas van **entre comillas simples**: sin ellas, `$` y `#` las recortan.

   | Variable | Staging | Producción |
   |---|---|---|
   | `APP_ENV` | `staging` | `production` |
   | `APP_DEBUG` | `false` | `false` |
   | `APP_KEY` | una propia | otra distinta |
   | `APP_URL` | URL de staging (la app solo responde a este dominio) | `https://www.4-evergone.com` |
   | `LOG_STACK`, `LOG_LEVEL` | `daily`, `info` | `daily`, `warning` |
   | `ADMIN_EMAIL`, `ADMIN_PASSWORD` | propios | propios, **nunca** `change-me` |
   | `DB_*`, `MAIL_*` | los del plan | los del plan |
   | `GTM_CONTAINER_ID` o `GA4_MEASUREMENT_ID` | vacío | uno de los dos |
   | `FIELDROUTES_ENABLED` | `false` | según WP-07 |

   Para generar una clave: `docker compose exec app php artisan key:generate --show`.
7. Encender el interruptor en GitHub y hacer el primer deploy.
8. Sembrar el usuario admin y las páginas iniciales y las redirecciones de Squarespace, **solo la primera vez**, por SSH: `php artisan db:seed --force`.
9. Cron cada minuto (✱): `cd DEPLOY_PATH && php artisan schedule:run >> /dev/null 2>&1`. Con ese cron también se vacía la cola. Usa la ruta de `PHP_BIN` si la definiste.

Si cambias el `.env` después, corre `php artisan optimize` y `php artisan cache:clear` en el servidor: la configuración y el HTML de las páginas están en caché.

### Qué toca y qué no toca un deploy

- **Reemplaza** todo el código, `vendor/` y los assets compilados. Lo que se edite a mano en el servidor se pierde, incluido el `.htaccess`.
- **No toca** `.env`, `storage/` (medios, CVs, logs), `public/storage` ni `public/.well-known`.
- **Vacía la caché**: el HTML guardado de las páginas apunta a los assets del build anterior.
- **No siembra ni sobrescribe contenido**: solo corre migraciones (regla 5 de `AGENTS.md`).
