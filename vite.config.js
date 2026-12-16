import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            // Las fuentes se descargan en el build y se sirven desde nuestro dominio (sin Google Fonts).
            fonts: [
                bunny('DM Sans', { weights: [400, 500, 700] }),
                bunny('DM Serif Display', { weights: [400] }),
            ],
        }),
        tailwindcss(),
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
