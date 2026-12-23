import { readFileSync } from 'node:fs';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

// Librerías que las secciones pueden usar (config/sections.php, ADR-0015). Se copian tal cual:
// son <script> clásicos que crean una variable global, no módulos.
const sectionLibraries = {
    name: 'section-libraries',
    apply: 'build',
    generateBundle() {
        for (const file of ['gsap.min.js', 'ScrollTrigger.min.js']) {
            const source = readFileSync(`node_modules/gsap/dist/${file}`, 'utf8').replace(/\n?\/\/# sourceMappingURL=.*$/m, '');
            this.emitFile({ type: 'asset', fileName: `vendor/${file}`, source });
        }
    },
};

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // Solo para el panel (AdminPanelProvider).
                'resources/css/admin.css',
                'resources/js/admin/editor.js',
            ],
            refresh: true,
            // Las fuentes se descargan en el build y se sirven desde nuestro dominio (sin Google Fonts).
            fonts: [
                bunny('DM Sans', { weights: [400, 500, 700] }),
                bunny('DM Serif Display', { weights: [400] }),
            ],
        }),
        tailwindcss(),
        sectionLibraries,
    ],
    server: {
        // Docker: escuchar en todas las interfaces pero anunciar localhost al navegador.
        host: '0.0.0.0',
        hmr: { host: 'localhost' },
        watch: {
            usePolling: true,
            ignored: ['**/storage/framework/views/**', '**/vendor/**'],
        },
    },
});
