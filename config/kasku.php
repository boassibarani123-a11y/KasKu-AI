<?php

return [
    // Kategori default yang dibuat saat workspace baru (onboarding).
    'default_categories' => [
        'expense' => [
            ['name' => 'Makan & minum', 'icon' => 'restaurant', 'color' => '#F97316'],
            ['name' => 'Transportasi', 'icon' => 'directions_bus', 'color' => '#3B82F6'],
            ['name' => 'Belanja', 'icon' => 'shopping_bag', 'color' => '#EC4899'],
            ['name' => 'Tagihan', 'icon' => 'receipt_long', 'color' => '#8B5CF6'],
            ['name' => 'Hiburan', 'icon' => 'movie', 'color' => '#14B8A6'],
            ['name' => 'Kesehatan', 'icon' => 'medical_services', 'color' => '#EF4444'],
            ['name' => 'Pendidikan', 'icon' => 'school', 'color' => '#6366F1'],
            ['name' => 'Lainnya', 'icon' => 'more_horiz', 'color' => '#64748B'],
        ],
        'income' => [
            ['name' => 'Gaji', 'icon' => 'payments', 'color' => '#0D9488'],
            ['name' => 'Uang saku', 'icon' => 'savings', 'color' => '#10B981'],
            ['name' => 'Freelance', 'icon' => 'work', 'color' => '#0EA5E9'],
            ['name' => 'Hadiah', 'icon' => 'redeem', 'color' => '#F59E0B'],
            ['name' => 'Lainnya', 'icon' => 'more_horiz', 'color' => '#64748B'],
        ],
    ],

    // Pilihan dompet yang disarankan di form (user tetap boleh mengetik sendiri).
    // Kontak dukungan untuk halaman legal (kosongkan = tampil placeholder).
    'support_email' => env('SUPPORT_EMAIL'),

    // Pendaftaran publik. Default ditutup: aplikasi untuk pemakaian pribadi, akun dibuat oleh admin
    // (halaman Lainnya -> Kelola akun, atau `php artisan kasku:user`).
    'registration_open' => (bool) env('REGISTRATION_OPEN', false),

    // Reverse proxy hosting (mis. Helipod/Cloudflare) yang meneruskan HTTPS: "*" atau daftar IP dipisah koma.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // Registrasi service worker PWA (matikan saat debugging aset).
    'pwa' => (bool) env('PWA_ENABLED', true),

    // Web Push (pengingat harian). Buat kunci: php artisan kasku:vapid
    'push' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:'.(env('SUPPORT_EMAIL') ?: 'admin@example.com')),
    ],

    'wallets' => ['Tunai', 'Rekening bank', 'GoPay', 'OVO', 'DANA', 'ShopeePay', 'Kartu kredit'],

    'transaction_sources' => ['manual', 'import', 'scan', 'ai', 'recurring'],
];
