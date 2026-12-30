import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        fs: {
            deny: ['.env', '.env.*', '*.{crt,pem}', '**/.git/**', '**/storage/**', '**/resources/photos/**',
                '**/resources/images/mayo_no.png', '**/resources/images/mayonaise-case.jpg'],
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
