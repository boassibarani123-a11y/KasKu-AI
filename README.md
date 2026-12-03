# KasKu AI

Aplikasi pencatat keuangan pribadi berbasis AI untuk anak kuliah dan pekerja muda di Indonesia.
Multi-tenant (workspace), bisa dipasang sebagai PWA, trial 3 hari, lalu akses seumur hidup sekali bayar
(harga diatur di `config/billing.php`, default Rp 29.000) lewat Midtrans.

> Proyek ini juga tugas akhir mata kuliah Laravel. Checklist ketentuan kuliah: [docs/CHECKLIST-KULIAH.md](docs/CHECKLIST-KULIAH.md).

## Fitur

- **Auth**: daftar/login email (Breeze) + Google (Socialite), verifikasi email, trial 3 hari sekali per akun.
- **Transaksi**: CRUD pemasukan/pengeluaran, pencarian, filter tipe/kategori/tanggal, pagination.
- **Kategori & anggaran** bulanan per kategori dengan progres dan peringatan.
- **AI** (Ollama/Claude, lewat queue, kuota harian): kategori otomatis bertingkat, scan struk (OCR), insight beranda, asisten chat. Aplikasi tetap jalan penuh tanpa AI. → [docs/AI.md](docs/AI.md)
- **Impor CSV mutasi** dengan pemetaan kolom dan deteksi duplikat; "Hubungkan bank" segera hadir (tanpa menyimpan kredensial bank/e-wallet).
- **Laporan bulanan** (arus kas 4 bulan, kategori terbesar, rasio menabung) + **export CSV & PDF**.
- **Dompet & saldo**: saldo awal per dompet, saldo berjalan, transfer antar-dompet (tidak dihitung sebagai pemasukan/pengeluaran).
- **Transaksi rutin**: harian/mingguan/bulanan dicatat otomatis oleh scheduler (idempotent, tidak dobel).
- **Target tabungan**: setor/tarik, progres, dan saran sisihan per bulan menuju tenggat.
- **Pengingat harian** lewat notifikasi push (Web Push/VAPID, tanpa data keuangan di notifikasi) + **mode gelap**.
- **Asisten menyusun draf transaksi**: "catat makan 25rb" → formulir terisi; tersimpan hanya setelah user menekan Simpan.
- **API JSON** (Sanctum): `/api/transactions` CRUD + register/login/logout. → [docs/ENDPOINTS.md](docs/ENDPOINTS.md)
- **Pembayaran** lifetime Midtrans Snap: webhook dengan verifikasi signature, cocokkan nominal, idempotent. → [docs/MIDTRANS.md](docs/MIDTRANS.md)
- **PWA**: installable, cache aset, halaman offline, antrean input offline lalu sinkron. → [docs/PWA.md](docs/PWA.md)
- **Landing page** dengan demo interaktif 100% di browser + halaman legal (DRAF, perlu ditinjau).

ERD: [docs/ERD.md](docs/ERD.md) · Deploy: [docs/DEPLOY.md](docs/DEPLOY.md) · **Sebelum dipakai orang lain: [docs/PRODUKSI.md](docs/PRODUKSI.md)**

## Stack

Laravel 12 · PHP 8.2+ · Breeze (Blade) · Tailwind CSS 3 · Alpine.js · MySQL/PostgreSQL (SQLite untuk test) ·
Queue driver database · Sanctum · Socialite · vite-plugin-pwa · Midtrans Snap · Pest.

## Instalasi lokal

Prasyarat: PHP 8.2+ (ekstensi `pdo_mysql`, `mbstring`, `gd`, `fileinfo`), Composer, Node 20+, MySQL (mis. Laragon).

```bash
composer install
npm install
cp .env.example .env          # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
```

Atur database di `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), buat database `kasku_ai`, lalu:

```bash
php artisan migrate --seed
npm run build                 # atau `npm run dev` saat mengembangkan
php artisan serve
```

Buka http://localhost:8000.

### Akun demo (dari seeder, password `password`)

| Email | Kondisi |
|---|---|
| `demo@kasku.test` | Lifetime, 60 transaksi contoh |
| `trial@kasku.test` | Trial aktif |
| `expired@kasku.test` | Trial habis (diarahkan ke Upgrade) |

### Menjalankan queue dan scheduler

Fitur AI dan pemeliharaan berjalan di belakang layar:

```bash
php artisan queue:work --tries=1 --timeout=300
php artisan schedule:work     # lokal; di server pakai cron (lihat docs/DEPLOY.md)
```

Tanpa worker, job AI menumpuk di tabel `jobs` (aplikasi tetap berfungsi tanpa hasil AI).
Scheduler menjalankan transaksi rutin (`recurring:run`) dan pengingat (`reminders:send`).

Notifikasi pengingat butuh kunci VAPID: `php artisan kasku:vapid`, salin hasilnya ke `.env`.
Push hanya jalan di `localhost` atau HTTPS.

## Konfigurasi

Semua konfigurasi sensitif ada di `.env` (lihat `.env.example`).

### Google OAuth

1. Google Cloud Console → *APIs & Services* → *Credentials* → *Create credentials* → *OAuth client ID* (Web application).
2. *Authorized redirect URI*: `http://localhost:8000/auth/google/callback` (produksi: `https://domainmu/auth/google/callback`).
3. Isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` di `.env`.

### Midtrans (sandbox)

1. Daftar di https://dashboard.sandbox.midtrans.com → *Settings* → *Access Keys*.
2. Isi `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION=false`.
3. *Settings* → *Payment* → *Notification URL*: `https://domainmu/payments/midtrans/notification`
   (lokal: pakai tunnel seperti ngrok/Cloudflare Tunnel). Detail & cara uji: [docs/MIDTRANS.md](docs/MIDTRANS.md).

Status lunas **hanya** diubah oleh webhook bersignature valid atau cek status server-ke-server, tidak pernah dari redirect browser.

### AI (Ollama)

```bash
ollama pull qwen2.5:3b
```

```dotenv
AI_DRIVER=ollama              # ollama | claude | none
OLLAMA_BASE_URL=http://127.0.0.1:11434/v1
OLLAMA_MODEL=qwen2.5:3b
AI_DAILY_QUOTA=20
```

Opsional Claude: `AI_DRIVER=claude`, `ANTHROPIC_API_KEY=...`. Matikan AI: `AI_DRIVER=none`.

Scan struk butuh OCR terpisah: pasang [Tesseract](https://github.com/UB-Mannheim/tesseract/wiki) (bahasa `ind`), lalu
`OCR_DRIVER=tesseract` (atau `OCR_DRIVER=http` + `OCR_HTTP_URL` untuk layanan OCR sendiri seperti PaddleOCR).
Di Windows isi `TESSERACT_PATH="C:/Program Files/Tesseract-OCR/tesseract.exe"`. Kalau file bahasa `ind.traineddata`
tidak bisa ditaruh di folder bawaan (butuh admin), simpan di folder lain (mis. `%LOCALAPPDATA%\tessdata`, sertakan juga
`eng.traineddata`) lalu isi `TESSDATA_DIR` dengan folder itu. Unduh dari https://github.com/tesseract-ocr/tessdata_best.

### Lain-lain

| Variabel | Fungsi |
|---|---|
| `BILLING_PRICE`, `BILLING_TRIAL_DAYS` | Harga lifetime & lama trial |
| `SUPPORT_EMAIL` | Kontak di halaman legal |
| `PWA_ENABLED` | Registrasi service worker |
| `MAIL_*` | Email verifikasi & reset password (lokal `MAIL_MAILER=log` → `storage/logs/laravel.log`) |

## Test

```bash
php artisan test
```

Test memakai SQLite in-memory, queue `sync`, AI & OCR dimatikan, dan `Http::fake()` (tanpa panggilan jaringan).
Cakupan: auth & trial/lifetime, CRUD & API transaksi, isolasi antar-workspace, webhook Midtrans (signature
valid/invalid, nominal, idempotensi), AI (skema JSON, retry, fallback, kuota, prompt injection), scan struk,
impor CSV, laporan & export, PWA/sinkron offline, landing & legal.

## Contoh file impor

[docs/contoh-mutasi.csv](docs/contoh-mutasi.csv) bisa dipakai untuk mencoba fitur **Lainnya → Impor CSV**.

## Struktur penting

```
app/Actions/SaveTransaction.php        simpan transaksi (web, API, scan) + kategorisasi
app/Models/Concerns/BelongsToWorkspace global scope multi-tenant
app/Http/Middleware/EnsureHasAccess    akses trial/lifetime
app/Services/Ai/                       AiProvider + driver, kuota, kategorisasi, OCR
app/Services/Import/                   TransactionSource, parser CSV, deteksi duplikat
app/Services/Payments/                 Midtrans gateway + PaymentService (webhook)
resources/js/{demo,offline,sw}.js      demo landing, antrean offline, service worker
routes/console.php                     perintah terjadwal
```

## Lisensi

Hak cipta pemilik proyek. Halaman Kebijakan Privasi, Syarat Layanan, dan Kebijakan Refund masih **draf** dan
wajib ditinjau manusia/ahli hukum sebelum produksi.
