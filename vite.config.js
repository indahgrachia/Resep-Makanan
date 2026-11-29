import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/passkeys.js',
            ],
            refresh: true,
            fonts: [
                // Font teks: tersedia sebagai CSS variable --font-jakarta
                bunny('Plus Jakarta Sans', {
                    alias: 'jakarta',
                    variable: '--font-jakarta',
                    weights: [400, 500, 600, 700],
                }),
                // Font judul: tersedia sebagai CSS variable --font-fraunces
                bunny('Fraunces', {
                    alias: 'fraunces',
                    variable: '--font-fraunces',
                    weights: [500, 600, 700],
                }),
            ],
        }),
        tailwindcss(),
    ]),
    server: {
        cors: true,
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/storage/framework/views/**',
                '**/vendor/**',
            ],
        },
    },
});
