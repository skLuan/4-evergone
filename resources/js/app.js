// JS del sitio público (ADR-0009): nativo y de mejora progresiva. Sin esto, todo se lee y se navega.

const toggle = document.querySelector('[data-menu-toggle]');
const panel = document.querySelector('[data-menu-panel]');

function setMenu(open) {
    if (!toggle || !panel) return;
    toggle.setAttribute('aria-expanded', String(open));
    panel.hidden = !open;
    toggle.querySelector('[data-icon-open]')?.classList.toggle('hidden', open);
    toggle.querySelector('[data-icon-close]')?.classList.toggle('hidden', !open);
    document.documentElement.classList.toggle('overflow-hidden', open);
}

toggle?.addEventListener('click', () => setMenu(toggle.getAttribute('aria-expanded') !== 'true'));

// Si la ventana pasa a escritorio con el menú abierto, se cierra (el panel es lg:hidden).
window.matchMedia('(min-width: 64rem)').addEventListener('change', (event) => {
    if (event.matches) setMenu(false);
});

const dropdowns = [...document.querySelectorAll('[data-dropdown]')];

// Abrir un dropdown cierra los demás; un clic fuera los cierra todos.
dropdowns.forEach((dropdown) => {
    dropdown.addEventListener('toggle', () => {
        if (dropdown.open) dropdowns.filter((d) => d !== dropdown).forEach((d) => (d.open = false));
    });
});

document.addEventListener('click', (event) => {
    dropdowns.forEach((d) => {
        if (d.open && !d.contains(event.target)) d.open = false;
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;

    const openDropdown = dropdowns.find((d) => d.open);
    if (openDropdown) {
        openDropdown.open = false;
        openDropdown.querySelector('summary')?.focus();
    }

    if (toggle?.getAttribute('aria-expanded') === 'true') {
        setMenu(false);
        toggle.focus();
    }
});
