import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        VitePWA({
            strategies: 'injectManifest',
            srcDir: 'resources/js',
            filename: 'sw.js',
            // sw.js & manifest ditulis ke public/ (bukan public/build) agar scope-nya "/".
            outDir: 'public',
            base: '/',
            scope: '/',
            buildBase: '/build/',
            injectRegister: false, // registrasi manual di resources/js/offline.js
            manifestFilename: 'manifest.webmanifest',
            includeAssets: [],
            // Manifest statis: public/manifest.webmanifest (dilayani di /manifest.webmanifest).
            manifest: false,
            injectManifest: {
                globDirectory: 'public/build',
                globPatterns: ['assets/*.{js,css,woff2}'],
                // Path relatif public/build -> URL absolut yang dilayani Laravel.
                manifestTransforms: [
                    async (entries) => ({
                        manifest: entries.map((e) => (e.url.startsWith('/') ? e : { ...e, url: '/build/' + e.url })),
                        warnings: [],
                    }),
                ],
                // Halaman offline ikut di-precache; revisi berubah tiap build.
                additionalManifestEntries: [
                    { url: '/offline', revision: String(Date.now()) },
                    { url: '/icons/icon-192.png', revision: '1' },
                ],
            },
            devOptions: { enabled: false },
        }),
    ],
});
