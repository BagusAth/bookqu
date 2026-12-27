import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // Each role entry starts Alpine. Shared/page entries register Alpine components on
            // `alpine:init`, so views must load them before their role `app.js` entry.
            input: [
                'resources/css/owner/app.css',
                'resources/css/owner/booking-page.css',
                'resources/css/customer/app.css',
                'resources/css/customer/landing.css',
                'resources/css/admin/app.css',
                'resources/css/auth/app.css',
                'resources/css/public/app.css',
                'resources/js/shared/ui.js',
                'resources/js/owner/app.js',
                'resources/js/owner/ui.js',
                'resources/js/owner/schedule.js',
                'resources/js/owner/landing-editor.js',
                'resources/js/customer/app.js',
                'resources/js/customer/service.js',
                'resources/js/customer/schedule.js',
                'resources/js/customer/checkout.js',
                'resources/js/customer/reschedule.js',
                'resources/js/admin/app.js',
                'resources/js/auth/app.js',
                'resources/js/public/landing/index.js',
                'resources/js/public/app.js',
            ],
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
