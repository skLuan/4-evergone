# CLAUDE.md

@AGENTS.md

## Para Claude Code en particular

### Al empezar una sesión
1. Lee `AGENTS.md` (incluido arriba), la **última entrada** de `docs/journal.md` y `docs/plans/roadmap.md`.
2. Identifica el siguiente paquete de trabajo (`⬜` con dependencias cumplidas) y lee su archivo `docs/plans/wp-XX-*.md`.
3. Si el usuario no dijo qué hacer, propón ese WP en una frase y empieza.
4. Crea una lista de tareas a partir de las casillas del WP.

### Mientras trabajas
- Comandos PHP dentro de Docker (`docker compose exec app …`), salvo que `php -v` funcione en el entorno.
- No cambies decisiones de `docs/adr/` en silencio: si algo no encaja, propón un ADR nuevo y pregúntale al usuario.
- Si necesitas algo del cliente (credenciales, textos, logos), anótalo en "Pendientes del cliente" del roadmap y sigue con lo demás.
- Cuando dudes de la API de Filament 5 o Laravel 13, lee el código en `vendor/` antes de escribir (está en un volumen de Docker: `docker compose exec app grep -rn … vendor/…`).

### Al cerrar
- Tests + Pint en verde.
- Entrada nueva en `docs/journal.md` y estado actualizado en el roadmap.
- Deja escrito en el journal el **prompt de continuación** para la siguiente sesión (qué WP sigue y cualquier contexto que no esté en los docs).
