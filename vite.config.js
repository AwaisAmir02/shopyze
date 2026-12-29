import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/editor.js', 'resources/js/builder/index.js', 'resources/css/builder-canvas.css', 'resources/js/themes.js', 'resources/js/plugins/search-appearance.js', 'resources/css/portal.css', 'resources/css/marketing.css', 'resources/js/marketing.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
