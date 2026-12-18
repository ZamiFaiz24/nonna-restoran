import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/sass/app.scss',
                'resources/css/app.css',
                'resources/css/app-tokens.css',
                'resources/css/admin-monitoring.css',
                'resources/css/kasir-bills-show.css',
                'resources/css/kasir-bills-index.css',
                'resources/css/kasir-payments-index.css',
                'resources/css/kasir-index.css',
                'resources/css/kasir-booking-index.css',
                'resources/css/kitchen-index.css',
                'resources/css/kitchen-history-index.css',
                'resources/js/app.js',
                'resources/js/public.js',
            ],
            refresh: true,
        }),
    ],
});
