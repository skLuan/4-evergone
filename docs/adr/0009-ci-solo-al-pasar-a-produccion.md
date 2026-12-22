# ADR-0009: CI solo al pasar a producción; pruebas locales primero

- **Estado:** Aceptado; el flujo de ramas y el disparador de producción los reemplaza ADR-0013 (el trabajo sale de `develop`; se publica con un tag `v*`)
- **Fecha:** 2026-12-17
- **Decide:** Lamb

## Contexto

- Los minutos de GitHub Actions cuestan dinero en la cuenta de The Lamb. El CI de WP-00/WP-01 corría en cada push a `main` y `staging` y en cada PR, más los PRs semanales de Dependabot.
- Todo el equipo puede correr tests y Pint en local con Docker (ADR-0007, ADR-0008).
- ADR-0005 ya define `staging` → staging y `main` → producción.

## Decisión

Pruebas **locales primero**: antes de cada push se corren `php artisan test` y `pint --test` en Docker (regla 9 de `AGENTS.md`). En GitHub Actions, el workflow `CI` corre **solo** en:

- PRs hacia `main` (el release `staging` → `main`, es decir, el paso a producción), y
- a mano (`workflow_dispatch`) desde la pestaña Actions.

Flujo de ramas: el trabajo sale de `staging` y vuelve a `staging` (merge o PR sin CI); para publicar, PR `staging` → `main`. Dependabot abre sus PRs contra `staging` una vez al mes. Si llega un push nuevo a un PR, el run anterior se cancela.

## Alternativas consideradas

| Opción | A favor | En contra |
|---|---|---|
| CI en cada push y PR (antes) | Detecta errores enseguida | Paga minutos por cada push |
| Sin CI, solo pruebas locales | Cero costo | Nada impide publicar si alguien olvida probar |
| **CI solo en el PR a `main` (elegida)** | Un run (~1 min facturado) por release; última barrera antes de producción | Un error que se cuela en `staging` se descubre recién en el release |

## Consecuencias

- Cada release a producción cuesta ~1 minuto de Actions.
- Un PR de trabajo que apunte a `main` en vez de `staging` dispara el CI: apuntar a `staging`.
- El deploy de WP-08 (push a `main`) no vuelve a correr los tests: ya pasaron en el PR.
- Revisar si: se rompe `staging` seguido por pruebas locales olvidadas, o los minutos dejan de ser un costo.
