# Prompts de continuación (planificador de sesiones)

Copia el prompt del WP que toca y pégalo al abrir Claude Code en `C:\DockerWorkspace\4-evergone`. Todos asumen que Claude lee primero `CLAUDE.md`.

## Prompt general (cuando no sabes qué sigue)
```
Lee CLAUDE.md, la última entrada de docs/journal.md y docs/plans/roadmap.md.
Dime en 3 líneas el estado del proyecto y cuál es el siguiente paquete de trabajo con dependencias cumplidas.
Luego léelo (docs/plans/wp-XX-*.md), arma la lista de tareas y empieza.
Al terminar: tests y Pint en verde, entrada nueva en el journal, roadmap actualizado y commit "WP-XX: resumen".
```

## WP-01: Entorno + GitHub + CI
```
Sigue CLAUDE.md. Trabaja en WP-01 (docs/plans/wp-01-entorno-y-ci.md).
El compose.yaml y el Dockerfile se escribieron sin probarse en Windows: levántalos, corrige lo que falle y documenta cada corrección en el journal.
Cuando el sitio (localhost:8000), el admin (/admin) y Mailpit (localhost:8025) funcionen y los tests pasen dentro de Docker, ayúdame a crear el repo en GitHub y a dejar el CI en verde.
```

## WP-02: Tema
```
Sigue CLAUDE.md. Trabaja en WP-02 (docs/plans/wp-02-tema.md). Usa el skill de frontend-design para la dirección visual.
Referencia: sitio actual https://www.4-evergone.com (marca verde #1a4a2e, DM Serif Display + DM Sans, audiencia B2B de HOAs y property managers).
Entregables: tokens, header con menú móvil accesible, footer, librería fe-* completa, página /_styleguide (solo fuera de producción) y docs/designers/brief.md sincronizado.
```

## WP-03: Bloques + saneamiento
```
Sigue CLAUDE.md. Trabaja en WP-03 (docs/plans/wp-03-bloques.md) siguiendo ADR-0011 (saneamiento) y ADR-0012 (medios).
Primero el saneamiento del bloque html (symfony/html-sanitizer con config propia, no la de Filament) con sus tests; luego la biblioteca de medios; después los bloques estructurados en el orden de la tabla, usando las clases fe-* de /_styleguide.
Cada bloque: clase en app/Filament/Blocks, vista en resources/views/blocks, registro en BlockRegistry y un test.
```

## WP-04: Roles, borradores, versiones, preview
```
Sigue CLAUDE.md. Trabaja en WP-04 (docs/plans/wp-04-admin-roles-versiones.md).
Roles admin/designer ya existen en users.role. Implementa policies, UserResource, flujo borrador → publicado, page_versions con restaurar y preview con URL firmada. Tests de policies obligatorios.
```

## WP-05: SEO
```
Sigue CLAUDE.md y ADR-0006. Trabaja en WP-05 (docs/plans/wp-05-seo.md).
Head completo, JSON-LD LocalBusiness/PestControl desde config/site.php, sitemap.xml, robots.txt por entorno, tabla redirects + middleware + seeder con el mapa de docs/migration/production-inventory.md.
```

## WP-06: Formularios y leads
```
Sigue CLAUDE.md y ADR-0004. Trabaja en WP-06 (docs/plans/wp-06-formularios-leads.md).
El lead se guarda antes de cualquier efecto externo. Careers: el campo de licencia solo aparece y es obligatorio para Field Technician y Field Supervisor; CV en disco privado.
```

## WP-07: FieldRoutes (solo con credenciales del cliente)
```
Sigue CLAUDE.md y ADR-0004. Trabaja en WP-07 (docs/plans/wp-07-fieldroutes.md).
Tengo las credenciales de FieldRoutes en el .env local y la documentación en docs/integrations/fieldroutes.md. Implementa cliente, mapper y job con reintentos; todo probado con Http::fake antes de tocar la API real.
```

## WP-08: Deploy
```
Sigue CLAUDE.md, ADR-0005 y ADR-0013. Trabaja en WP-08 (docs/plans/wp-08-deploy.md).
La guía (docs/deploy.md) y .github/workflows/deploy.yml ya están escritos, sin probar contra un servidor. Staging va provisionalmente en public_html/4-evergone de luane.online (ADR-0022): comprueba que ese repo ya excluye la carpeta (PR skLuan/PersonalLaravelWepPage#17) y que la carpeta existe, guíame por la configuración única, haz el primer deploy a staging y corrige la guía donde Hostinger se comporte distinto. No subas secretos al repo.
```

## WP-09 a WP-12
```
Sigue CLAUDE.md. Trabaja en el WP que corresponda de docs/plans/wp-09-12-migracion-a-lanzamiento.md.
Para WP-09 tengo el export XML de Squarespace en storage/app/private/squarespace-export.xml: úsalo para reemplazar los textos sembrados por los exactos, aplicando las correcciones del inventario.
```
