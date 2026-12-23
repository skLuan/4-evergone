# ADR-0019: Preview de cada sección dentro del editor de páginas

- **Estado:** Aceptado · implementado en WP-13
- **Fecha:** 2026-12-22
- **Decide:** Lamb
- **Relación:** extiende a todos los bloques el live preview de ADR-0015 §5. No cambia el preview de página completa de ADR-0014.

## Contexto

- El botón *Preview* abre la página completa en otra pestaña y muestra **lo último guardado**. Para revisar una sección hay que guardar, cambiar de pestaña y buscarla.
- En el editor los bloques son formularios: en una página de diez no se sabe cuál es cuál sin abrirlos.
- ADR-0015 da preview en vivo al bloque HTML. Los demás bloques (hero, FAQ, CTA…) también lo necesitan.

## Decisión

**Cada sección tiene su propio preview dentro del editor, con lo que se está escribiendo y sin guardar. El preview de página completa se queda como está.**

| | Preview de sección | Preview de página |
|---|---|---|
| Dónde | En el mismo editor | Pestaña nueva |
| Muestra | Lo que se escribe, sin guardar | El último borrador guardado |
| Sirve para | Diseñar y corregir | Ver el conjunto y compartir con el cliente |

### Cómo se usa
- En la cabecera de cada bloque, junto a duplicar y borrar, tres modos: **Edit · Split · Preview**.
  - **Edit**: solo el formulario o el código.
  - **Split**: edición a la izquierda, resultado a la derecha. En pantallas angostas, uno debajo del otro.
  - **Preview**: solo el resultado.
- Barra del preview: **Mobile · Tablet · Desktop**, y **Replay** para repetir las animaciones.
- Arriba de la lista, **Preview all** muestra todas las secciones en orden, para reconocerlas y reordenarlas.
- El editor recuerda el modo en ese navegador.

### Cómo funciona
- Una sola pieza para todos los bloques: el panel envía tipo y datos sin guardar, y el servidor responde con la misma vista del sitio (`blocks/<type>.blade.php`), con el CSS del sitio. Lo que se ve es lo que saldría publicado.
- Se muestra en el **iframe aislado** de ADR-0015 (`sandbox="allow-scripts"`, sin `allow-same-origin`), también en bloques sin JS: el CSS del panel y el del sitio no se mezclan.
- Se actualiza ~400 ms después de dejar de escribir. Si llega una respuesta vieja, se descarta.
- Solo se cargan los previews abiertos y visibles en pantalla.
- El alto se ajusta al contenido, con un máximo; pasado ese máximo, se desplaza por dentro. Así una sección con `100vh` no crece sin fin.
- Si faltan datos o algo falla, el preview lo dice y el editor sigue funcionando.
- La misma pieza sirve para secciones guardadas (ADR-0017), header y footer (ADR-0018) y el sistema de diseño (ADR-0016).

## Alternativas consideradas

| Opción | Complejidad | A favor | En contra |
|---|---|---|---|
| `blockPreviews()` de Filament | Baja | Ya existe | Imprime el HTML dentro del panel: el JS del borrador correría con la sesión del admin y los estilos se mezclan. Además pasa la edición a una ventana aparte, sin vista dividida |
| Página completa al lado del editor | Media | Se ve el conjunto | Poco espacio; recarga toda la página en cada cambio |
| Editar sobre la página (tipo Elementor) | Muy alta | Lo más visual | Otro producto; no cabe antes del go-live |
| Capturas de pantalla | Media | Lista muy liviana | Sin animaciones ni tiempo real; el servidor necesita un navegador |
| **Iframe aislado por sección (elegida)** | Media | Seguro, fiel y una sola pieza para todo | Hay que cuidar cuántos se cargan a la vez |

## Consecuencias

- Se diseña una sección sin guardar ni cambiar de pestaña.
- La sección se ve **sola**: el espacio con sus vecinas, los choques entre secciones y las animaciones que dependen del scroll de la página se revisan en el preview de página.
- Los enlaces no navegan dentro del preview de sección.
- Las vistas de los bloques deben soportar datos incompletos, porque se dibujan mientras se escribe.
- Cada pausa al escribir es una petición al servidor. Con pocos editores no es problema en Hostinger; si se siente lento, se sube la espera.
- Revisar si los diseñadores piden ver la página completa en vivo: es la segunda fase de ADR-0015.
