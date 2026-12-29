import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/tenant.js', 'resources/js/pengelola.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
