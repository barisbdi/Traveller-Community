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
                bunny('Instrument Sans', { weights: [400, 500, 600, 700], subsets: ['latin', 'latin-ext'] }),
                bunny('Alata', { weights: [400], subsets: ['latin', 'latin-ext'] }),
                // Kalanlar yalnızca paylaşım resminde kullanılır, o an yüklenir.
                bunny('Figtree', { weights: [400, 500, 600, 700], subsets: ['latin', 'latin-ext'], preload: false, optimizedFallbacks: false }),
                bunny('Young Serif', { weights: [400], subsets: ['latin', 'latin-ext'], preload: false, optimizedFallbacks: false }),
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
