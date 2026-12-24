import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // app.js and customer.js start Alpine. The page entries register Alpine components on
            // `alpine:init`, so views must load them before those two.
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/customer.js',
                'resources/js/owner/ui.js',
                'resources/js/owner/schedule.js',
                'resources/js/owner/booking-page.js',
                'resources/js/customer/program.js',
                'resources/js/customer/schedule.js',
                'resources/js/customer/checkout.js',
                'resources/js/customer/reschedule.js',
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
