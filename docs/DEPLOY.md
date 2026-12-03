# Deploy KasKu AI

Panduan untuk VPS Linux (Ubuntu 24.04) dengan Nginx + PHP-FPM + MySQL. Hosting lain (Laravel Forge,
Ploi, cPanel dengan SSH) mengikuti langkah yang sama.

## 1. Kebutuhan server

- PHP 8.2+ dengan ekstensi: `bcmath ctype curl fileinfo gd mbstring openssl pdo_mysql tokenizer xml zip intl`
- Composer 2, Node 20+ (hanya untuk build aset; bisa juga build di CI lalu unggah `public/build` + `public/sw.js`)
- MySQL 8 / MariaDB 10.6+ (atau PostgreSQL 15+)
- HTTPS wajib (service worker PWA, cookie aman, webhook Midtrans)
- Supervisor untuk queue worker, cron untuk scheduler
- Opsional: Ollama (server terpisah dengan RAM ≥ 8 GB) dan Tesseract (`apt install tesseract-ocr tesseract-ocr-ind`)

## 2. Kode & dependensi

```bash
cd /var/www
git clone <repo> kasku && cd kasku
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # menghasilkan public/build dan public/sw.js
cp .env.example .env && php artisan key:generate
```

## 3. `.env` produksi (ringkas)

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://kasku.example.com
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_DATABASE=kasku_ai
DB_USERNAME=kasku
DB_PASSWORD=<kuat>

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=smtp                  # wajib untuk email verifikasi
MAIL_HOST=... MAIL_USERNAME=... MAIL_PASSWORD=... MAIL_FROM_ADDRESS=no-reply@kasku.example.com

GOOGLE_CLIENT_ID=... GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://kasku.example.com/auth/google/callback

MIDTRANS_SERVER_KEY=... MIDTRANS_CLIENT_KEY=...
MIDTRANS_IS_PRODUCTION=false      # ubah ke true hanya setelah uji sandbox selesai

AI_DRIVER=ollama                  # atau claude / none
OLLAMA_BASE_URL=http://10.0.0.5:11434/v1   # jaringan privat, jangan buka Ollama ke internet
OCR_DRIVER=tesseract
SUPPORT_EMAIL=halo@kasku.example.com
```

## 4. Migrasi & optimasi

```bash
php artisan migrate --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
chown -R www-data:www-data storage bootstrap/cache
```

Jangan jalankan `db:seed` di produksi (seeder membuat akun demo berpassword `password`).

## 5. Nginx

```nginx
server {
    listen 443 ssl http2;
    server_name kasku.example.com;
    root /var/www/kasku/public;
    index index.php;
    client_max_body_size 8M;          # unggah struk 5 MB, CSV 2 MB

    add_header X-Content-Type-Options nosniff;
    add_header Referrer-Policy strict-origin-when-cross-origin;
    add_header X-Frame-Options SAMEORIGIN;

    location = /sw.js { add_header Cache-Control "no-cache"; try_files $uri =404; }
    location /build/ { add_header Cache-Control "public, max-age=31536000, immutable"; }

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ /\.(?!well-known) { deny all; }
}
```

`sw.js` wajib `no-cache` agar pembaruan service worker cepat sampai ke pengguna.

## 6. Queue worker (Supervisor)

`/etc/supervisor/conf.d/kasku-worker.conf`:

```ini
[program:kasku-worker]
command=php /var/www/kasku/artisan queue:work database --sleep=3 --tries=1 --timeout=300 --max-time=3600
user=www-data
numprocs=2
autostart=true
autorestart=true
stopwaitsecs=310
redirect_stderr=true
stdout_logfile=/var/www/kasku/storage/logs/worker.log
```

```bash
supervisorctl reread && supervisorctl update && supervisorctl start kasku-worker:*
```

## 7. Scheduler (cron)

```cron
* * * * * www-data cd /var/www/kasku && php artisan schedule:run >> /dev/null 2>&1
```

Menjalankan: `reminders:send` (5 menit), `orders:expire-stale` (15 menit), `recurring:run`, `scans:prune` & `imports:prune` (per jam), `queue:prune-failed` (harian).

Daftar lengkap persiapan produksi (email, Midtrans, Google, AI, VAPID, backup, dll.): [PRODUKSI.md](PRODUKSI.md).

## 8. Integrasi pihak ketiga

- **Midtrans**: set Notification URL `https://kasku.example.com/payments/midtrans/notification`; uji alur sandbox
  (lihat [MIDTRANS.md](MIDTRANS.md)) sebelum `MIDTRANS_IS_PRODUCTION=true` dan memakai server key produksi.
- **Google OAuth**: tambahkan redirect URI produksi dan domain di OAuth consent screen.

## 9. Setiap rilis

```bash
php artisan down --render="errors::503"
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
```

## 10. Checklist sebelum go-live

- [ ] `APP_DEBUG=false`, HTTPS aktif, `SESSION_SECURE_COOKIE=true`
- [ ] Email verifikasi terkirim (SMTP)
- [ ] Webhook Midtrans sandbox lulus: bayar, pending, expire, notifikasi ganda
- [ ] Queue worker & cron berjalan (`php artisan queue:monitor database:default`, cek `storage/logs`)
- [ ] Backup database harian + uji restore
- [ ] Halaman legal sudah ditinjau dan bagian `[ … ]` diisi, `SUPPORT_EMAIL` diisi
- [ ] Ollama tidak terbuka ke internet publik; kuota AI sesuai kapasitas server
