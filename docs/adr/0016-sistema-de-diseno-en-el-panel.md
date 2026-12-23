# ADR-0016: Sistema de diseño visible y editable en el panel

- **Estado:** Aceptado · pendiente de implementar (WP-15)
- **Fecha:** 2026-12-22
- **Decide:** Lamb
- **Al implementarlo:** cambia la regla 8 de `AGENTS.md` y completa ADR-0010 (la guía deja de ser solo `/_styleguide`).

## Contexto

- Las reglas de diseño están repartidas: tokens y clases en `resources/css/app.css`, ejemplos en `/_styleguide` (404 en producción) y el brief en `docs/designers/brief.md`. Un diseñador no ve nada de eso desde el panel.
- Se pide un módulo tipo Figma: ver colores, tipografías y cada clase con su nombre y su CSS, leer el brief y poder editarlo todo.
- 4-Evergone ya tiene su sistema, así que el módulo **arranca con el que existe**. Un proyecto nuevo arrancaría del mismo módulo y configuraría el suyo.
- El CSS se compila con Tailwind en el deploy. En producción no hay Node: lo que se edite en el panel no puede depender de compilar.
- Regla 5 de `AGENTS.md`: contenido en la base, código en Git. Un sistema editable desde la web queda en medio.

## Decisión

**El sistema base sigue en Git. El panel lo muestra completo y guarda en la base solo los cambios, que se aplican encima sin compilar.**

### Qué se ve y qué se edita (`/admin/design-system`)

| Pestaña | Se ve | Se edita |
|---|---|---|
| **Foundations** | Colores, tipografías, radios, con su variable CSS | El valor de cada token |
| **Components** | Cada clase `fe-*`: ejemplo en vivo, nombre, uso, CSS y botón de copiar | CSS adicional por clase, con *Reset to default* |
| **Brief** | El brief completo, con la tabla de clases generada | Las reglas en texto. Botón **Copy brief for AI** |
| **History** | Quién cambió qué | Restaurar |

### Cómo se aplican los cambios
- El CSS compilado ya usa variables (`.fe-btn--primary { background-color: var(--color-brand-800) }`). Cambiar un token es imprimir después de `app.css`:
  ```css
  @layer theme      { :root { --color-brand-800: #1a4a2e; } }
  @layer components { .fe-card { border-radius: 1rem; } }
  ```
- Al usar las mismas capas de Tailwind, el orden queda claro: base < cambios del panel < utilidades < CSS de la sección (ADR-0015).
- En el panel se escribe **CSS normal, no `@apply` ni clases de Tailwind**, porque no hay compilación. El CSS que se muestra es el compilado, leído por el navegador del ejemplo en vivo.
- Los cambios se suman a la clase base. Para anular una propiedad se escribe otro valor.

### Datos
- Tabla `design_systems` con una sola fila: `published` JSON y `draft` JSON (`tokens`, `rules`, `brief`), más `design_system_versions`.
- Mismo flujo que las páginas (ADR-0014): el diseñador guarda un borrador, el admin publica. Un cambio aquí **afecta a todo el sitio**, así que antes de publicar se previsualiza sobre la guía y sobre una página real.

### Patrones interactivos (después)
- Por ahora todo el JS va en el editor de cada sección (ADR-0015). Cuando una animación se repita, pasa al sistema como **patrón**: una clase que anima sola, por ejemplo `fe-fx-reveal`.
- El código del patrón vive en Git (`resources/js/patterns/`), revisado una vez, y se carga solo en las páginas que lo usan. La clase se documenta igual que las demás: ejemplo en vivo, nombre y uso, en una pestaña **Interactions**, y entra al brief para que la IA la use.
- Para que mover código sea fácil, el JS de sección ya se escribe a partir de `section`, no de toda la página.
- Con el tiempo hay menos JS suelto que revisar al publicar. Los patrones son código, no texto editable en el panel.

### Una sola lista de clases
- Nombre, grupo y descripción de cada clase pasan a un catálogo en código (`resources/design-system/classes.php`). De ahí salen la pestaña Components y la tabla del brief.
- `DesignerBriefTest` compara el catálogo con `app.css` y la guía.
- El texto del brief sigue en Git como valor inicial; si se edita en el panel, manda el del panel.

## Alternativas consideradas

| Opción | Complejidad | A favor | En contra |
|---|---|---|---|
| Solo lectura | Baja | Resuelve "tenerlo a la vista"; sin riesgo | No se edita: cada cambio es un deploy |
| Todo el CSS en la base | Alta | Editable al 100 % | Se pierde Tailwind en `fe-*`, el historial de Git y los tests; un error rompe todo el sitio |
| Editar en el panel y hacer commit a GitHub | Alta | Git sigue siendo la única fuente | Token de GitHub en producción; cada color espera un deploy |
| Sincronizar con Figma | Alta | Figma como origen | Otra integración antes del go-live; se puede sumar después sobre los mismos tokens |
| **Base en Git + cambios en la base de datos (elegida)** | Media | Inmediato, reversible, sin compilar | Dos lugares que mirar para saber el estilo final |

## Consecuencias

- Cambiar el verde de marca o el radio de las tarjetas no necesita desarrollo ni deploy.
- El estilo final es Git + base. El panel marca lo que difiere del original, y conviene pasar a Git los cambios que se queden.
- Si un deploy renombra o quita una clase con cambios guardados, el panel la marca como huérfana.
- `/_styleguide` usa la misma vista que el panel; no se mantienen dos.
- Cambiar colores puede romper el contraste: el editor avisa si una pareja baja de 4,5:1.
- Las fuentes se eligen entre las ya incluidas; agregar una nueva sigue siendo un deploy.
- Los patrones interactivos empiezan cuando haya casos repetidos reales, no antes.
- Crear clases `fe-*` nuevas desde el panel queda para una segunda fase.
- Revisar si: hay más de un sitio sobre este código (haría falta una fila por sitio) o si los cambios guardados crecen tanto que la base de Git ya no describe el sitio.
