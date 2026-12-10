<?php

return [
    /*
    | Driver model: "ollama" (endpoint OpenAI-compatible), "claude" (opsional), atau "none".
    | Semua pemanggilan model WAJIB lewat App\Services\Ai\Contracts\AiProvider.
    */
    'driver' => env('AI_DRIVER', 'ollama'),

    'ollama' => [
        'base_url' => rtrim((string) env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434/v1'), '/'),
        'model' => env('OLLAMA_MODEL', 'qwen2.5:3b'),
        'api_key' => env('OLLAMA_API_KEY'), // opsional, untuk gateway OpenAI-compatible yang butuh kunci
    ],

    'claude' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-haiku-5-5'),
        'base_url' => 'https://api.anthropic.com/v1',
    ],

    'timeout' => (int) env('AI_TIMEOUT', 30),          // detik per panggilan model
    'max_output_tokens' => (int) env('AI_MAX_TOKENS', 600),
    'daily_quota' => (int) env('AI_DAILY_QUOTA', 20),  // aksi AI per user per hari
    'per_minute' => (int) env('AI_PER_MINUTE', 6),     // rate limit endpoint AI per user
    'cache_days' => (int) env('AI_CACHE_DAYS', 30),    // cache kategori per teks deskripsi
    'max_input_chars' => 4000,                         // batas teks data (struk/deskripsi) yang dikirim

    'ocr' => [
        // "none" | "tesseract" | "http" (mis. layanan PaddleOCR terpisah)
        'driver' => env('OCR_DRIVER', 'none'),
        'tesseract_path' => env('TESSERACT_PATH', 'tesseract'),
        'tesseract_lang' => env('TESSERACT_LANG', 'ind+eng'),
        // Folder *.traineddata opsional (mis. bila folder bawaan butuh admin untuk ditambah bahasa).
        'tessdata_dir' => env('TESSDATA_DIR'),
        'http_url' => env('OCR_HTTP_URL'), // POST multipart "image", balas {"text": "..."}
        'timeout' => (int) env('OCR_TIMEOUT', 40),
    ],

    // Aturan kata kunci tingkat 1 (gratis, tanpa model). Nama harus cocok dengan kategori default.
    'keyword_rules' => [
        'expense' => [
            'Makan & minum' => ['makan', 'warteg', 'warung', 'nasi', 'bakso', 'mie', 'kopi', 'coffee', 'cafe', 'resto', 'ayam', 'gofood', 'grabfood', 'shopeefood', 'snack', 'jajan', 'minum', 'teh', 'starbucks', 'mcd', 'kfc', 'pizza', 'sate', 'soto', 'martabak', 'roti', 'bakery', 'bread', 'breadtalk', 'croissant', 'donut', 'dunkin', 'jco', 'chatime', 'boba'],
            'Transportasi' => ['gojek', 'goride', 'grab', 'maxim', 'ojek', 'ojol', 'bensin', 'pertalite', 'pertamax', 'spbu', 'parkir', 'tol', 'krl', 'mrt', 'transjakarta', 'busway', 'kereta', 'angkot', 'taksi', 'bus'],
            'Belanja' => ['indomaret', 'alfamart', 'alfamidi', 'supermarket', 'shopee', 'tokopedia', 'lazada', 'belanja', 'baju', 'sepatu', 'hypermart', 'superindo'],
            'Tagihan' => ['listrik', 'pln', 'token', 'pdam', 'air', 'wifi', 'indihome', 'internet', 'pulsa', 'kuota', 'paket data', 'kos', 'sewa', 'bpjs', 'cicilan', 'langganan'],
            'Hiburan' => ['bioskop', 'nonton', 'cgv', 'xxi', 'netflix', 'spotify', 'youtube premium', 'game', 'steam', 'konser', 'karaoke'],
            'Kesehatan' => ['apotek', 'obat', 'dokter', 'klinik', 'rumah sakit', 'vitamin', 'halodoc'],
            'Pendidikan' => ['buku', 'fotokopi', 'print', 'kursus', 'spp', 'ukt', 'semester', 'seminar', 'udemy', 'alat tulis'],
        ],
        'income' => [
            'Gaji' => ['gaji', 'salary', 'payroll', 'part-time', 'part time'],
            'Uang saku' => ['uang saku', 'ortu', 'orang tua', 'kiriman', 'transfer ibu', 'transfer ayah'],
            'Freelance' => ['freelance', 'honor', 'project', 'proyek', 'fee', 'komisi', 'desain'],
            'Hadiah' => ['hadiah', 'thr', 'angpao', 'bonus', 'kado'],
        ],
    ],
];
