# ADR-0013: Producción se publica con un tag `v*`; el trabajo sale de `develop`

- **Estado:** Aceptado
- **Fecha:** 2026-12-22
- **Decide:** Lamb
- **Reemplaza en parte:** ADR-0005 (punto 1: disparador y aprobación de producción) y ADR-0009 (flujo de ramas)

## Contexto

- ADR-0005 desplegaba producción con cada push a `main`, más una aprobación manual en GitHub. Mergear y publicar eran el mismo acto, y no quedaba un nombre para cada versión.
- ADR-0009 usaba `staging` como rama base del trabajo. Con deploy automático a staging, cada merge de trabajo sería un deploy.
- Los tests se corren en local para ahorrar minutos de Actions; eso no cambia.
- Nada impedía abrir un PR a `main` desde una rama cualquiera.

## Decisión

1. **Ramas:** el trabajo sale de `develop` y vuelve a `develop`. `staging` solo recibe `develop`. `main` solo recibe PRs desde `staging`, y el workflow `CI` falla si vienen de otra rama.
2. **Staging:** cada push a `staging` despliega, sin tests.
3. **Producción:** solo se despliega con un tag `vX.Y.Z` cuyo commit esté en `main`. El tag se crea después del merge y sustituye la aprobación manual del environment, que queda como opción.
4. **Tests en Actions:** solo en el PR `staging` → `main`. Ningún deploy los repite.
5. **Rollback:** volver a desplegar un tag anterior a mano (`workflow_dispatch`).

El procedimiento está en `docs/deploy.md`.

## Alternativas consideradas

| Opción | A favor | En contra |
|---|---|---|
| Push a `main` despliega, con aprobación (ADR-0005) | Un paso menos | Mergear es publicar; las versiones no tienen nombre; la aprobación depende del plan de GitHub si el repo es privado |
| Tag en `staging` antes del PR | La versión se conoce al probar | El tag apunta a un commit que aún no pasó el CI |
| **Tag en `main` después del merge (elegida)** | Publicar es un acto aparte; rollback por nombre; el commit ya pasó el CI | Un paso más; si se olvida el tag, `main` va por delante de producción |

## Consecuencias

- `main` puede tener código sin publicar. Lo que está en producción es el último tag desplegado, no la punta de `main`.
- Un arreglo urgente también pasa por `develop` y `staging`; para cortar una caída se usa el rollback.
- El rollback no revierte migraciones: deben ser compatibles con la versión anterior del código.
- El bloqueo real de merges a `main` depende de activar el ruleset en GitHub; el workflow solo marca el error.
- Revisar si: los arreglos urgentes se atascan por trabajo sin terminar en `staging`, o el sitio pasa a otro hosting.
