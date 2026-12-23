/** Barra fija, paneles movibles y capas del editor de páginas (ADR-0021). */

const MARGIN = 16;
let topLayer = 1;

export function pageEditor() {
    let observer = null;

    return {
        init() {
            // El preview fijo y los saltos a una sección necesitan saber cuánto tapa la barra.
            observer = new ResizeObserver(() => {
                document.documentElement.style.setProperty('--pe-bar-height', `${this.$refs.bar.offsetHeight}px`);
            });
            observer.observe(this.$refs.bar);
        },

        destroy() {
            observer?.disconnect();
        },
    };
}

export function floatingPanel({ name, width }) {
    const key = `page-panel:${name}`;
    let opener = null;

    const saved = () => {
        try {
            const value = JSON.parse(localStorage.getItem(key));
            return Number.isFinite(value?.x) && Number.isFinite(value?.y) ? value : null;
        } catch {
            return null;
        }
    };

    return {
        name,
        isOpen: false,
        x: 0,
        y: 0,
        level: 0,
        room: 640,

        get panelStyle() {
            return {
                left: `${this.x}px`,
                top: `${this.y}px`,
                width: `${width}px`,
                maxHeight: `${this.room}px`,
                zIndex: 21 + this.level,
            };
        },

        toggle() {
            if (this.isOpen) return this.close();
            opener = document.activeElement;
            this.open();
            this.$nextTick(() => this.$refs.handle.focus({ preventScroll: true }));
        },

        open() {
            if (this.isOpen) return;
            const bar = document.querySelector('.pe-bar')?.getBoundingClientRect().bottom ?? 0;
            const start = saved() ?? { x: innerWidth - width - 24 - (name === 'seo' ? 296 : 0), y: bar + 12 };
            this.isOpen = true;
            this.raise();
            this.$nextTick(() => this.place(start.x, start.y));
        },

        close() {
            this.isOpen = false;
            opener?.focus?.({ preventScroll: true });
            opener = null;
        },

        /** El último que se toca queda encima, siempre por debajo de la barra superior y los modales. */
        raise() {
            if (this.level === topLayer) return;
            topLayer = (topLayer % 8) + 1;
            this.level = topLayer;
        },

        place(x = this.x, y = this.y) {
            if (!this.isOpen) return;
            this.x = Math.max(MARGIN, Math.min(x, innerWidth - width - MARGIN));
            this.y = Math.max(72, Math.min(y, innerHeight - 200));
            // Llega hasta el borde de la ventana y el resto se recorre por dentro.
            this.room = Math.min(640, innerHeight - this.y - MARGIN);
        },

        nudge(x, y) {
            this.place(this.x + x, this.y + y);
            this.remember();
        },

        grab(event) {
            if (event.button !== 0) return;
            const offset = { x: event.clientX - this.x, y: event.clientY - this.y };
            const handle = event.currentTarget;
            const drag = (move) => this.place(move.clientX - offset.x, move.clientY - offset.y);
            const drop = () => {
                handle.removeEventListener('pointermove', drag);
                handle.removeEventListener('pointerup', drop);
                handle.removeEventListener('pointercancel', drop);
                this.remember();
            };
            handle.setPointerCapture(event.pointerId);
            handle.addEventListener('pointermove', drag);
            handle.addEventListener('pointerup', drop);
            handle.addEventListener('pointercancel', drop);
        },

        remember() {
            try {
                localStorage.setItem(key, JSON.stringify({ x: this.x, y: this.y }));
            } catch {
                // Sin almacenamiento, el panel vuelve a su sitio inicial.
            }
        },
    };
}

/** Primer título del código. DOMParser no ejecuta scripts ni carga imágenes. */
function headingOf(code) {
    if (!code) return '';
    const heading = new DOMParser().parseFromString(code, 'text/html').querySelector('h1, h2, h3');
    return heading?.textContent.replace(/\s+/g, ' ').trim() ?? '';
}

export function pageLayers({ path, schemaComponent, types }) {
    let effect = null;
    let observer = null;
    let timer = null;
    let frame = null;
    let blocks = {};
    let heldUntil = 0;

    const items = () => [...document.querySelectorAll('.pe-body .fi-fo-builder-items > [x-sortable-item]')];
    const keyOf = (item) => item.getAttribute('x-sortable-item');

    return {
        layers: [],
        active: null,

        init() {
            effect = window.Alpine.effect(() => {
                blocks = JSON.parse(JSON.stringify(this.$wire.$get(path) ?? {}));
                this.schedule();
            });

            // El orden se lee de la página: el objeto de Livewire no siempre lo refleja tras mover.
            observer = new MutationObserver(() => this.schedule());
            observer.observe(document.querySelector('.pe-body'), { childList: true, subtree: true });

            this.onScroll = () => {
                cancelAnimationFrame(frame);
                frame = requestAnimationFrame(() => this.track());
            };
            window.addEventListener('scroll', this.onScroll, { passive: true });
        },

        schedule() {
            clearTimeout(timer);
            timer = setTimeout(() => this.refresh(), 150);
        },

        refresh() {
            this.layers = items().map((item) => {
                const key = keyOf(item);
                const { type, data = {} } = blocks[key] ?? {};
                const { label = 'Section', icon = '' } = types[type] ?? {};
                const usesCode = type === 'html' || data.format === 'html';
                const name = data.label || (usesCode ? headingOf(data.html) : data.heading);

                return { key, icon, type: label, name: String(name || label) };
            });
            this.track();
        },

        /** La sección que está bajo la barra. */
        track() {
            if (performance.now() < heldUntil) return;
            const line = document.querySelector('.pe-bar').getBoundingClientRect().bottom + 80;
            const passed = items().filter((item) => item.getBoundingClientRect().top <= line);
            this.active = keyOf(passed.at(-1) ?? items()[0] ?? document.body);
        },

        select(key) {
            const item = items().find((candidate) => keyOf(candidate) === key);
            if (!item) return;
            item.dispatchEvent(new CustomEvent('expand'));
            this.active = key;
            // Mientras se desplaza no sigue a las secciones que pasan, y las últimas no llegan arriba.
            heldUntil = performance.now() + 1000;
            // Espera a que la sección abierta tenga su alto: antes, la página puede ser muy corta para llegar.
            setTimeout(() => {
                const isCalm = matchMedia('(prefers-reduced-motion: reduce)').matches;
                item.scrollIntoView({ block: 'start', behavior: isCalm ? 'auto' : 'smooth' });
            }, 60);
        },

        move(key, step) {
            const order = this.layers.map((layer) => layer.key);
            const from = order.indexOf(key);
            const to = from + step;
            if (to < 0 || to >= order.length) return;
            order.splice(to, 0, ...order.splice(from, 1));
            this.reorder(order);
        },

        drop() {
            const { sortable } = this.$refs.list;
            const order = sortable.toArray();
            // Devuelve el DOM a como lo dejó Alpine; si no, x-for mueve de nuevo lo ya movido.
            sortable.sort(this.layers.map((layer) => layer.key), false);
            this.reorder(order);
        },

        reorder(order) {
            const current = this.layers;
            if (order.join() === current.map((layer) => layer.key).join()) return;
            this.layers = order.map((key) => current.find((layer) => layer.key === key));
            this.$wire.mountAction('reorder', { items: order }, { schemaComponent });
        },

        destroy() {
            clearTimeout(timer);
            cancelAnimationFrame(frame);
            window.Alpine.release(effect);
            observer?.disconnect();
            window.removeEventListener('scroll', this.onScroll);
        },
    };
}
