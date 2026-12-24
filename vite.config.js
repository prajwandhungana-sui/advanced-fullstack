import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Khand', {
                    weights: [600, 700],
                    subsets: ['latin', 'devanagari'],
                    preload: false,
                    optimizedFallbacks: false,
                }),
                bunny('Mukta', {
                    weights: [400, 600, 700],
                    subsets: ['latin', 'devanagari'],
                    preload: false,
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
