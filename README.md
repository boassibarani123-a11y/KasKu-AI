# KasKu AI

Aplikasi pencatat keuangan pribadi berbasis AI untuk anak kuliah dan pekerja muda di Indonesia.
Untuk **pemakaian pribadi**: tanpa pembayaran, langganan, atau trial. Pendaftaran umum ditutup; admin membuatkan
akun untuk orang lain, dan setiap akun punya data sendiri yang terpisah (multi-tenant per workspace). Bisa dipasang sebagai PWA.

> Pasang di HP (Android/iOS), APK, dan animasi pembuka: [docs/APLIKASI-HP.md](docs/APLIKASI-HP.md).

> Proyek ini juga tugas akhir mata kuliah Laravel. Checklist ketentuan kuliah: [docs/CHECKLIST-KULIAH.md](docs/CHECKLIST-KULIAH.md).

## Fitur

- **Akun**: login email (Breeze) + Google (Socialite) untuk akun yang sudah ada. Pendaftaran umum ditutup
  (`REGISTRATION_OPEN=false`); admin membuat, mereset kata sandi, menonaktifkan, atau menghapus akun di **Lainnya → Kelola akun**.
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
- **PWA**: installable, cache aset, halaman offline, antrean input offline lalu sinkron. → [docs/PWA.md](docs/PWA.md)
- **Landing page** dengan demo interaktif 100% di browser + halaman legal (DRAF, perlu ditinjau).

ERD: [docs/ERD.md](docs/ERD.md) · Deploy: [docs/DEPLOY.md](docs/DEPLOY.md) · **Sebelum dipakai orang lain: [docs/PRODUKSI.md](docs/PRODUKSI.md)**

## Stack

Laravel 12 · PHP 8.2+ · Breeze (Blade) · Tailwind CSS 3 · Alpine.js · MySQL/PostgreSQL (SQLite untuk test) ·
Queue driver database · Sanctum · Socialite · vite-plugin-pwa · Pest.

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
| `demo@kasku.test` | **Admin** (bisa membuat akun), 60 transaksi contoh |
| `teman@kasku.test` | Pengguna biasa, 10 transaksi contoh |

### Membuat akun admin (tanpa seeder / di server)

```bash
php artisan kasku:user emailkamu@gmail.com --name="Nama Kamu" --admin
```

Kata sandi diketik tersembunyi. Perintah yang sama tanpa `--admin` membuat akun biasa, dan untuk email yang sudah
ada akan mengganti kata sandinya. Akun lain bisa dibuat dari halaman **Lainnya → Kelola akun**.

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
tidak bisa ditaruh di folder bawaan (butuh admin), simpan di folder lain (mis. `C:\Users\<nama>\tessdata`, jangan di dalam AppData; sertakan juga
`eng.traineddata`) lalu isi `TESSDATA_DIR` dengan folder itu. Unduh dari https://github.com/tesseract-ocr/tessdata_best.

### Lain-lain

| Variabel | Fungsi |
|---|---|
| `REGISTRATION_OPEN` | `false` (default): pendaftaran umum ditutup, akun dibuat admin |
| `SUPPORT_EMAIL` | Kontak di halaman legal |
| `PWA_ENABLED` | Registrasi service worker |
| `MAIL_*` | Email verifikasi & reset password (lokal `MAIL_MAILER=log` → `storage/logs/laravel.log`) |

## Test

```bash
php artisan test
```

Test memakai SQLite in-memory, queue `sync`, AI & OCR dimatikan, dan `Http::fake()` (tanpa panggilan jaringan).
Cakupan: auth, pendaftaran tertutup & kelola akun admin, CRUD & API transaksi, isolasi antar-workspace, AI (skema JSON, retry, fallback, kuota, prompt injection), scan struk,
impor CSV, laporan & export, PWA/sinkron offline, landing & legal.

## Contoh file impor

[docs/contoh-mutasi.csv](docs/contoh-mutasi.csv) bisa dipakai untuk mencoba fitur **Lainnya → Impor CSV**.

## Struktur penting

```
app/Actions/SaveTransaction.php        simpan transaksi (web, API, scan) + kategorisasi
app/Models/Concerns/BelongsToWorkspace global scope multi-tenant
app/Http/Middleware/                   akun aktif, admin, pendaftaran tertutup
app/Http/Controllers/UserAdminController.php  kelola akun (khusus admin)
app/Services/Ai/                       AiProvider + driver, kuota, kategorisasi, OCR
app/Services/Import/                   TransactionSource, parser CSV, deteksi duplikat
resources/js/{demo,offline,sw}.js      demo landing, antrean offline, service worker
routes/console.php                     perintah terjadwal
```

## Lisensi

Hak cipta pemilik proyek. Halaman Kebijakan Privasi dan Syarat Layanan masih **draf**; tinjau sebelum dipakai luas.
