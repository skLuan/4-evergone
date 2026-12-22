# ADR-0021: Barra fija, paneles movibles y hero en HTML

- **Estado:** Aceptado (pedido por Lamb al revisar WP-13), implementado en WP-13
- **Fecha:** 2026-12-22
- **Relacionado:** ADR-0006 (un solo `<h1>`), ADR-0015 (código por sección), ADR-0019 (preview por sección)

## Contexto
El editor de páginas tenía cuadros dentro de cuadros, el SEO en otra pestaña y las acciones arriba, fuera de vista al bajar. El hero solo se armaba con campos, pero los diseñadores entregan los heroes en HTML como el resto de las secciones.

## Decisión
1. **Barra fija** (`PageEditor`) con el título y la dirección editables ahí mismo, el estado y las acciones: Layers, SEO, Preview, Save draft, Publish. Va dentro del formulario, así que la validación es la de siempre. En pantallas de menos de 768 px no es fija, porque taparía media pantalla.
2. **Paneles movibles** para SEO y Layers. Se arrastran, se mueven con las flechas y recuerdan su sitio en ese navegador. Si un campo del panel tiene un error al guardar, el panel se abre solo.
3. **Layers** lista las secciones en orden; un clic lleva a la sección, y arrastrar o Alt + ↑ ↓ la mueve. Usa la acción de reordenar de Filament, no un guardado propio.
4. **Hero en HTML por defecto**, con *Simple fields* como segunda opción. Es el mismo bloque `hero` con `data.format`; los heroes guardados sin `format` siguen usando campos y no cambian.
5. **El hero es la única sección que conserva su `<h1>`**, y solo el primero. Si el código no trae ninguno, la página pone su título en un `<h1>` oculto a la vista y el editor avisa.

## Alternativas descartadas
- **Un bloque nuevo `hero_html`:** dos bloques podrían poner `<h1>` y habría que impedir que convivan.
- **Permitir `<h1>` en cualquier bloque HTML:** rompe la regla de un solo `<h1>`.
- **Cabecera de Filament con campos aparte:** dos formularios sobre los mismos datos.

## Consecuencias
- El JS del hero pasa por la misma revisión al publicar y el mismo apagado que el de las demás secciones (`SectionCode::fromBlock()`).
- `PageEditor` depende de clases CSS de Filament (`.fi-fo-builder-item`, `.fi-input-wrp`): revisar el editor al actualizar Filament.
