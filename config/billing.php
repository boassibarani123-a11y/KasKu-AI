<?php

return [
    // Harga lisensi seumur hidup (sekali bayar). Jangan hardcode di tempat lain.
    'price' => (int) env('BILLING_PRICE', 29000),
    'currency' => env('BILLING_CURRENCY', 'IDR'),
    'product_name' => env('BILLING_PRODUCT_NAME', 'KasKu AI Seumur Hidup'),
    'trial_days' => (int) env('BILLING_TRIAL_DAYS', 3),
];
