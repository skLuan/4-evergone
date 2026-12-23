/**
 * Edit / Split / Preview de un bloque (ADR-0019). Envía los datos sin guardar al servidor y muestra
 * la respuesta en un iframe aislado: el JS del borrador nunca corre en el dominio del panel.
 */

const DEVICES = {
    mobile: { width: 375, height: 760 },
    tablet: { width: 768, height: 1024 },
    desktop: { width: 1280, height: 900 },
};

const DELAY = 400;

const remember = (key, value) => {
    try {
        localStorage.setItem(key, value);
    } catch {
        // Sin almacenamiento, el editor funciona igual.
    }
};

const recall = (key, allowed, fallback) => {
    try {
        const value = localStorage.getItem(key);
        return allowed.includes(value) ? value : fallback;
    } catch {
        return fallback;
    }
};

export default ({ url, type, path }) => {
    let timer = null;
    let request = null;
    let effect = null;
    let observers = [];
    let onMessage = null;
    let lastSent = null;
    let html = '';
    let isMeasured = false;

    return {
        mode: recall(`section-mode:${type}`, ['edit', 'split', 'preview'], 'edit'),
        device: recall('section-device', Object.keys(DEVICES), 'desktop'),
        data: '',
        isOnScreen: false,
        isLoading: false,
        error: null,
        warnings: [],
        scriptErrors: [],
        paneWidth: 0,
        height: 300,

        init() {
            effect = window.Alpine.effect(() => {
                this.data = JSON.stringify(this.$wire.$get(path) ?? {});
            });

            this.$watch('data', () => this.schedule());
            this.$watch('mode', () => this.schedule(0));
            this.$watch('device', () => this.show());

            // Los bloques cerrados o fuera de pantalla no piden preview.
            const visibility = new IntersectionObserver(([entry]) => {
                this.isOnScreen = entry.isIntersecting;
                if (this.isOnScreen) this.schedule(0);
            }, { rootMargin: '300px' });
            visibility.observe(this.$root);

            const size = new ResizeObserver(([entry]) => (this.paneWidth = entry.contentRect.width));
            size.observe(this.$refs.stage);
            observers = [visibility, size];

            onMessage = (event) => {
                if (event.source !== this.$refs.frame.contentWindow) return;
                const message = event.data ?? {};
                if (message.type === 'section-height') this.fit(Number(message.height));
                if (message.type === 'section-error') this.addScriptError(message);
            };
            window.addEventListener('message', onMessage);
        },

        get isPreviewing() {
            return this.mode !== 'edit';
        },

        get scale() {
            return this.paneWidth ? Math.min(1, this.paneWidth / DEVICES[this.device].width) : 1;
        },

        get frameStyle() {
            return { width: `${DEVICES[this.device].width}px`, height: `${this.height}px`, transform: `scale(${this.scale})` };
        },

        get stageStyle() {
            return { height: `${Math.ceil(this.height * this.scale)}px` };
        },

        get frameBoxStyle() {
            return { width: `${Math.floor(DEVICES[this.device].width * this.scale)}px` };
        },

        setMode(mode, isRemembered = true) {
            this.mode = mode;
            if (isRemembered) remember(`section-mode:${type}`, mode);
        },

        setDevice(device) {
            this.device = device;
            remember('section-device', device);
        },

        schedule(delay = DELAY) {
            clearTimeout(timer);
            if (!this.isPreviewing || !this.isOnScreen) return;
            timer = setTimeout(() => this.load(), delay);
        },

        async load() {
            const body = this.data;
            if (body === lastSent) return;

            request?.abort();
            const current = (request = new AbortController());
            this.isLoading = true;

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    signal: current.signal,
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ type, data: JSON.parse(body) }),
                });

                if (!response.ok) {
                    throw new Error([401, 403, 419].includes(response.status) ? 'Your session expired. Reload the page.' : 'The preview could not be loaded.');
                }

                const result = await response.json();
                if (current.signal.aborted) return;

                lastSent = body;
                html = result.html;
                this.warnings = result.warnings;
                this.error = null;
                this.show();
            } catch (error) {
                if (error.name !== 'AbortError') this.error = error.message;
            } finally {
                if (request === current) this.isLoading = false;
            }
        },

        /** Carga el iframe de nuevo: así las animaciones empiezan desde cero. */
        show() {
            if (!html) return;
            isMeasured = false;
            this.scriptErrors = [];
            this.height = DEVICES[this.device].height;
            this.$nextTick(() => (this.$refs.frame.srcdoc = html));
        },

        /** Se ajusta al contenido una vez y después solo crece, hasta el alto del dispositivo. */
        fit(height) {
            if (!Number.isFinite(height)) return;
            const next = Math.min(Math.max(Math.ceil(height), 80), DEVICES[this.device].height);
            if (!isMeasured || next > this.height) this.height = next;
            isMeasured = true;
        },

        addScriptError({ message, line }) {
            const text = `${message}${line ? ` (line ${line} of the script)` : ''}`;
            if (this.scriptErrors.length < 5 && !this.scriptErrors.includes(text)) this.scriptErrors.push(text);
        },

        destroy() {
            clearTimeout(timer);
            request?.abort();
            window.Alpine.release(effect);
            observers.forEach((observer) => observer.disconnect());
            window.removeEventListener('message', onMessage);
        },
    };
};
