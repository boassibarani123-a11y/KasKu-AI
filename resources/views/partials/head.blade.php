<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
@if (request()->hasSession())
<meta name="csrf-token" content="{{ csrf_token() }}">
@endif
<meta name="theme-color" content="#6D5BD0">
<script>
    // Tema diterapkan sebelum CSS dirender agar tidak berkedip. Pilihan disimpan di perangkat (localStorage).
    (function () {
        var mq = window.matchMedia('(prefers-color-scheme: dark)');
        function apply(pref) {
            var dark = pref === 'dark' || (pref !== 'light' && mq.matches);
            document.documentElement.classList.toggle('dark', dark);
        }
        function pref() { try { return localStorage.getItem('kasku.theme') || 'system'; } catch (e) { return 'system'; } }
        window.kaskuSetTheme = function (value) {
            try { localStorage.setItem('kasku.theme', value); } catch (e) {}
            apply(value);
        };
        apply(pref());
        mq.addEventListener && mq.addEventListener('change', function () { apply(pref()); });
    })();
</script>
@if (! empty($splash))
<script>
    // Animasi pembuka: sekali per sesi saat aplikasi terpasang dibuka (atau ?splash=1 untuk melihatnya di browser).
    (function () {
        try {
            var q = new URLSearchParams(location.search).get('splash');
            var installed = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
            if (q === '0') return;
            if (q === '1' || (installed && !sessionStorage.getItem('kasku.splash'))) {
                sessionStorage.setItem('kasku.splash', '1');
                document.documentElement.classList.add('kasku-splash');
            }
        } catch (e) {}
    })();
</script>
@endif
<script>
    // Tangkap tawaran instal PWA sedini mungkin (event bisa muncul sebelum Alpine siap); dipakai tombol "Pasang aplikasi".
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        window.__kaskuInstallPrompt = e;
        window.dispatchEvent(new Event('kasku:installable'));
    });
</script>
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="kasku-sw" content="{{ config('kasku.pwa') ? 'on' : 'off' }}">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="KasKu">
<title>{{ isset($title) && $title ? $title.' — ' : '' }}{{ config('app.name', 'KasKu AI') }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0..1,0&display=block" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
