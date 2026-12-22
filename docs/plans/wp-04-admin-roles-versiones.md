# WP-04: Admin: roles, borradores, versiones y preview

## Objetivo
Dar acceso a los diseñadores sin riesgo: editan borradores, el admin publica, todo cambio queda versionado.

## Tareas
1. Columna `role` en `users` (`admin` | `designer`) con enum PHP `App\Enums\UserRole`. Policies: `PagePolicy` (designer: ver, crear, editar; publicar y borrar solo admin), `UserPolicy` (solo admin). `User::canAccessPanel()` para ambos roles.
2. Recurso `UserResource` (solo admin) para invitar diseñadores.
3. Flujo de publicación: los designers solo pueden guardar `draft`. Acción "Publicar" visible solo para admin. Opcional: acción "Solicitar revisión" que notifica al admin.
4. Tabla `page_versions` + observer que guarda una versión en cada `saved`. Relation manager en `PageResource` con acción "Restaurar".
5. Preview: ruta `GET /preview/pages/{page}` con URL firmada temporal (30 min), renderiza aunque esté en borrador, con `noindex`. Botón "Vista previa" en el formulario de la página.

> **Hecho el 22 dic.** El flujo quedó como dice ADR-0014: guardar no cambia el estado, deja los cambios pendientes. No se hizo la acción opcional "Solicitar revisión": la lista de páginas tiene la etiqueta y el filtro "Unpublished changes".

## Criterios de aceptación
- [x] Un usuario `designer` no puede publicar ni ver usuarios (tests de policy).
- [x] Restaurar una versión deja la página como estaba (como borrador; un admin la publica, ADR-0014).
- [x] La preview de un borrador funciona y la URL expira.
