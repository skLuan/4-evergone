// JS del editor de páginas en el panel: editor de código (ADR-0015) y preview por sección (ADR-0019).
import sectionCodeEditor from './section-code-editor.js';
import sectionWorkspace from './section-workspace.js';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('sectionCodeEditor', sectionCodeEditor);
    window.Alpine.data('sectionWorkspace', sectionWorkspace);
});

// Botón del ojo en la cabecera de cada bloque: abre el bloque si estaba cerrado.
window.toggleSectionPreview = (button) => {
    const item = button.closest('.fi-fo-builder-item');
    item?.dispatchEvent(new CustomEvent('expand'));
    item?.querySelector('[data-section-workspace]')?.dispatchEvent(new CustomEvent('section-preview-toggle'));
};
