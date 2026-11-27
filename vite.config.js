import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/ai-helper.css',
                'resources/css/landing.css',
                'resources/js/app.js',
                'resources/js/ai-helper.js',
                'resources/js/landing.js',
                'resources/js/chess-practice.js',
                'resources/js/club-chess.js',
            ],
            refresh: true,
        }),
    ],
});
