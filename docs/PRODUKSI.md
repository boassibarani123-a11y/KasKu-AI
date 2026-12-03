# Persiapan sebelum KasKu AI dipakai orang lain

Daftar ini berisi hal yang **harus kamu lengkapi sendiri** (akun, kunci rahasia, keputusan bisnis/hukum),
karena tidak bisa dan tidak boleh dikerjakan otomatis dari kode. Kerjakan berurutan; centang jika sudah.

Semua nilai rahasia disimpan di file `.env` di server, **jangan** di-commit ke Git.
Setelah mengubah `.env` di server, jalankan `php artisan optimize` lalu `php artisan queue:restart`.

> Ringkasan prioritas
> 1. Wajib sebelum ada pengguna sungguhan: server + domain + HTTPS, `.env` produksi, email SMTP, worker & cron, backup, tinjauan legal.
> 2. Wajib sebelum menerima uang: Midtrans produksi.
> 3. Opsional tapi disarankan: login Google, AI di server, notifikasi pengingat, OCR, pemantauan error.

---

## 1. Server, domain, dan HTTPS

**Butuh:** VPS Linux (Ubuntu 22.04/24.04, minimal 2 vCPU / 2 GB RAM tanpa AI lokal) dan domain (mis. `kasku.id`).

1. Beli domain (Niagahoster, Rumahweb, Cloudflare Registrar, dll.).
2. Sewa VPS (Biznet Gio, IDCloudHost, DigitalOcean, Vultr; pilih lokasi Jakarta/Singapura).
3. Di panel DNS domain, buat record **A** `@` → IP VPS, dan `www` → IP VPS.
4. Pasang PHP 8.3+, MySQL 8, Nginx, Node 20, Composer, Supervisor. Langkah lengkap ada di [DEPLOY.md](DEPLOY.md) bagian 1–5.
5. Pasang sertifikat HTTPS gratis:
   ```bash
   sudo apt install certbot python3-certbot-nginx
   sudo certbot --nginx -d kasku.id -d www.kasku.id
   ```
   Certbot memperbarui sertifikat otomatis. Cek: `sudo certbot renew --dry-run`.

> HTTPS **wajib**: notifikasi push, PWA (pasang ke layar utama), dan cookie aman tidak jalan tanpa HTTPS.

## 2. File `.env` produksi

Salin `.env.example` menjadi `.env` di server, lalu ubah minimal:

```dotenv
APP_ENV=production
APP_DEBUG=false            # WAJIB false: kalau true, error menampilkan isi .env ke pengunjung
APP_URL=https://kasku.id
LOG_LEVEL=warning
SESSION_SECURE_COOKIE=true
DB_DATABASE=kasku_ai
DB_USERNAME=kasku          # buat user MySQL khusus, jangan root
DB_PASSWORD=(kata sandi panjang acak)
SUPPORT_EMAIL=halo@kasku.id
```

Lalu:
```bash
php artisan key:generate   # hanya SEKALI saat pertama; jangan diulang (sesi & data terenkripsi jadi tidak terbaca)
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Jangan jalankan `db:seed` di produksi kecuali seeder kategori default (seeder demo membuat akun demo).

## 3. Email (verifikasi akun & reset kata sandi)

Saat ini `MAIL_MAILER=log`, jadi email hanya ditulis ke `storage/logs`. Pengguna sungguhan **tidak bisa verifikasi akun** sebelum ini diganti.

Pilihan layanan (semuanya punya paket gratis untuk awal): **Brevo** (300 email/hari), **Mailgun**, **Resend**, **Amazon SES**, atau SMTP Gmail/Google Workspace (bukan untuk volume besar).

Contoh dengan Brevo:
1. Daftar di brevo.com → menu **SMTP & API** → **SMTP** → buat *SMTP key*.
2. Verifikasi domain pengirim (menu **Senders, Domains**): tambahkan record DNS **SPF**, **DKIM**, dan **DMARC** yang diberikan Brevo ke panel DNS domainmu. Tanpa ini email masuk folder spam.
3. Isi `.env`:
   ```dotenv
   MAIL_MAILER=smtp
   MAIL_HOST=smtp-relay.brevo.com
   MAIL_PORT=587
   MAIL_USERNAME=(login SMTP dari Brevo)
   MAIL_PASSWORD=(SMTP key)
   MAIL_SCHEME=null
   MAIL_FROM_ADDRESS="halo@kasku.id"
   MAIL_FROM_NAME="KasKu AI"
   ```
4. Uji: `php artisan tinker --execute="Mail::raw('Tes KasKu', fn (\$m) => \$m->to('emailkamu@gmail.com')->subject('Tes'));"`
   lalu daftar akun baru dan pastikan email verifikasi sampai.

## 4. Queue worker dan scheduler (cron)

Tanpa ini: AI, scan struk, kategorisasi otomatis, transaksi rutin, pengingat, dan kedaluwarsa order **tidak berjalan**.

1. **Worker (Supervisor)**: buat `/etc/supervisor/conf.d/kasku-worker.conf` sesuai [DEPLOY.md](DEPLOY.md) bagian 6
   (`--timeout=300`, `stopwaitsecs=310`), lalu:
   ```bash
   sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start kasku-worker:*
   ```
2. **Cron**: `sudo crontab -u www-data -e`, tambahkan:
   ```cron
   * * * * * cd /var/www/kasku && php artisan schedule:run >> /dev/null 2>&1
   ```
3. Cek: `php artisan schedule:list` menampilkan `reminders:send`, `recurring:run`, `orders:expire-stale`, `scans:prune`, `imports:prune`, `queue:prune-failed`.
4. Setiap rilis kode baru: `php artisan queue:restart` (worker lama memakai kode lama sampai di-restart).

## 5. Midtrans produksi (sebelum menerima uang sungguhan)

1. Daftar/aktifkan akun **Midtrans Production** di dashboard.midtrans.com. Lengkapi data usaha, KTP/NPWP, rekening pencairan; tunggu verifikasi (beberapa hari kerja).
2. Selesaikan uji sandbox dulu (lihat [MIDTRANS.md](MIDTRANS.md)): bayar sukses, pending, expire, dan notifikasi ganda.
3. Di dashboard **Production** → **Settings → Access Keys**: salin *Server Key* dan *Client Key*.
4. **Settings → Configuration → Payment Notification URL**:
   `https://kasku.id/payments/midtrans/notification`
   (harus HTTPS dan bisa diakses publik; server memverifikasi signature, mencocokkan order dan nominal, dan idempotent).
5. Isi `.env`:
   ```dotenv
   MIDTRANS_SERVER_KEY=Mid-server-xxxx
   MIDTRANS_CLIENT_KEY=Mid-client-xxxx
   MIDTRANS_IS_PRODUCTION=true
   ```
6. Tentukan harga final di `.env` (`BILLING_PRICE`) atau `config/billing.php`.
7. Lakukan 1 transaksi nyata nominal kecil dari HP sendiri, pastikan status akun berubah lifetime **setelah webhook masuk**, bukan setelah redirect.

> Aplikasi tidak pernah menyimpan kredensial bank/e-wallet pengguna; pembayaran sepenuhnya di halaman Midtrans.

## 6. Login Google (opsional)

1. Buka console.cloud.google.com → buat project "KasKu AI".
2. **APIs & Services → OAuth consent screen**: tipe *External*, isi nama aplikasi, email dukungan, logo, domain `kasku.id`,
   tautan Kebijakan Privasi (`https://kasku.id/kebijakan-privasi`) dan Syarat (`https://kasku.id/syarat-layanan`). Scope cukup `email`, `profile`, `openid`.
3. **Credentials → Create credentials → OAuth client ID** → *Web application*:
   - Authorized JavaScript origins: `https://kasku.id`
   - Authorized redirect URIs: `https://kasku.id/auth/google/callback`
4. Isi `.env`:
   ```dotenv
   GOOGLE_CLIENT_ID=xxxx.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=xxxx
   GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
   ```
5. Di consent screen klik **Publish app** (selama status *Testing*, hanya akun yang didaftarkan sebagai tester yang bisa login).

## 7. AI di server

Di laptop kamu AI berjalan di Ollama + GPU. VPS biasa **tidak punya GPU**, jadi pilih salah satu:

| Pilihan | Biaya | Kecepatan | Cara |
|---|---|---|---|
| **A. Claude API (disarankan)** | bayar per pemakaian (kecil untuk kuota 20 aksi/hari/user) | 1–3 detik | `AI_DRIVER=claude` |
| B. Ollama `qwen2.5:3b` di CPU VPS | gratis, butuh RAM ≥ 8 GB | 20–60 detik/jawaban | `AI_DRIVER=ollama` |
| C. VPS dengan GPU + `qwen2.5:7b` | mahal per bulan | 3–10 detik | `AI_DRIVER=ollama` |
| D. Matikan AI | gratis | – | `AI_DRIVER=none`; fitur lain tetap jalan |

**Pilihan A (Claude API):**
1. Daftar di console.anthropic.com → **Billing**: isi saldo/kartu → **API Keys**: buat key.
2. Set batas pengeluaran bulanan (**Limits**) supaya tagihan tidak melebihi anggaran.
3. `.env`:
   ```dotenv
   AI_DRIVER=claude
   ANTHROPIC_API_KEY=sk-ant-xxxx
   ANTHROPIC_MODEL=claude-haiku-5-5
   AI_TIMEOUT=30
   AI_DAILY_QUOTA=20
   ```
4. Sebutkan di Kebijakan Privasi bahwa **ringkasan angka agregat** (bukan catatan atau identitas) dikirim ke penyedia AI.

**Pilihan B (Ollama di VPS):** pasang Ollama, `ollama pull qwen2.5:3b`, `OLLAMA_MODEL=qwen2.5:3b`, `AI_TIMEOUT=100`.
Pastikan port 11434 **tidak** terbuka ke internet (`sudo ufw deny 11434`); Ollama hanya diakses dari `127.0.0.1`.

## 8. Notifikasi pengingat harian (Web Push)

1. Di server: `php artisan kasku:vapid` → salin 2 baris yang muncul ke `.env`, tambahkan subject:
   ```dotenv
   VAPID_PUBLIC_KEY=Bxxxx
   VAPID_PRIVATE_KEY=xxxx
   VAPID_SUBJECT=mailto:halo@kasku.id
   ```
   **Jangan pernah ganti kunci ini** setelah ada pengguna berlangganan; kalau diganti, semua perangkat harus mengaktifkan ulang.
2. `php artisan optimize`. Pastikan cron (langkah 4) berjalan; `reminders:send` jalan tiap 5 menit.
3. Uji: buka **Lainnya → Pengaturan** di HP (Chrome Android, atau iPhone setelah *Tambahkan ke Layar Utama*), aktifkan pengingat,
   tekan **Aktifkan di perangkat ini**, lalu **Kirim notifikasi uji**.
4. Di Windows, jika `kasku:vapid` gagal dengan "Unable to create the key", set variabel lingkungan
   `OPENSSL_CONF` ke file `openssl.cnf` milik PHP (di Laragon: `C:\laragon\bin\php\php-8.x\extras\ssl\openssl.cnf`). Di Linux tidak perlu.

## 9. OCR scan struk (opsional)

```bash
sudo apt install tesseract-ocr tesseract-ocr-ind
```
`.env`: `OCR_DRIVER=tesseract`, `TESSERACT_PATH=/usr/bin/tesseract`, `TESSERACT_LANG=ind+eng`. Kosongkan `TESSDATA_DIR` di Linux.

## 10. Backup database

Data keuangan pengguna tidak boleh hilang. Minimal:

1. Buat skrip `/usr/local/bin/kasku-backup.sh`:
   ```bash
   #!/bin/sh
   mysqldump --single-transaction -u kasku -p'KATASANDI' kasku_ai | gzip > /var/backups/kasku-$(date +%F).sql.gz
   find /var/backups -name 'kasku-*.sql.gz' -mtime +14 -delete
   ```
   `chmod 700` skrip itu.
2. Cron root: `30 2 * * * /usr/local/bin/kasku-backup.sh`
3. Salin backup ke luar server (Google Drive via `rclone`, S3, atau Backblaze B2), karena backup di server yang sama ikut hilang jika server rusak.
4. **Uji restore** sekali sebulan ke database lain: `gunzip < file.sql.gz | mysql -u root kasku_restore_test`.
5. Backup juga file `.env` (simpan di pengelola kata sandi, bukan di Git).

## 11. Pemantauan error dan keamanan server

- **Error monitoring**: daftar Sentry (gratis untuk skala kecil) → `composer require sentry/sentry-laravel` → `php artisan sentry:publish --dsn=...`. Atau minimal cek `storage/logs/laravel.log` rutin.
- **Uptime**: UptimeRobot / Better Stack memantau `https://kasku.id/up` dan mengirim email jika situs mati.
- **Firewall**: `sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable`.
- Login SSH pakai kunci, matikan login password root (`PermitRootLogin no`, `PasswordAuthentication no`).
- `sudo apt install unattended-upgrades` untuk pembaruan keamanan otomatis.
- Pastikan folder `storage/` dan `bootstrap/cache/` milik `www-data`, dan `.env` tidak bisa diakses dari browser (`https://kasku.id/.env` harus 404).

## 12. Legal (wajib ditinjau manusia)

Halaman **Kebijakan Privasi** dan **Syarat & Ketentuan** di aplikasi masih **draf**.

1. Isi semua bagian bertanda `[ … ]` di `resources/views/legal/*.blade.php`: nama badan usaha/pemilik, alamat, email dukungan, tanggal berlaku.
2. Pastikan sesuai **UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP)**: tujuan pemrosesan, dasar hukum (persetujuan), hak pengguna
   (akses, koreksi, hapus akun & data), masa simpan, pihak ketiga (Midtrans, penyedia email, penyedia AI, Google), dan kontak untuk permintaan data.
3. Tinjau halaman **Kebijakan Refund** (`/kebijakan-refund`) untuk lisensi lifetime.
4. Minta **ahli hukum** meninjau sebelum aplikasi dibuka untuk umum/berbayar. Jika berbentuk usaha, pertimbangkan pendaftaran PSE di Kominfo/Komdigi.

## 13. Uji akhir sebelum diumumkan

- [ ] `https://kasku.id` terbuka dengan gembok HTTPS; `/.env` → 404; halaman error tidak menampilkan detail (APP_DEBUG=false)
- [ ] Daftar akun baru → email verifikasi sampai → trial aktif
- [ ] Lupa kata sandi → email reset sampai
- [ ] Login Google berhasil (jika diaktifkan)
- [ ] Catat transaksi, anggaran, dompet & transfer, target tabungan, transaksi rutin (cek tercatat otomatis keesokan harinya)
- [ ] Asisten AI menjawab; "catat makan 25rb" menghasilkan draf; scan struk terbaca
- [ ] Laporan CSV dan PDF terunduh
- [ ] Pengingat: notifikasi uji sampai di HP
- [ ] Pasang PWA di HP, mode offline menyimpan antrean lalu tersinkron saat online
- [ ] Bayar lisensi nominal nyata → status lifetime aktif setelah webhook; webhook dikirim ulang tidak dobel
- [ ] Backup pertama terbentuk dan berhasil di-restore
- [ ] Hapus/ubah kata sandi akun demo bila seeder demo pernah dijalankan

## Ringkasan isian `.env` yang perlu kamu dapatkan

| Variabel | Dari mana |
|---|---|
| `APP_URL`, `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false` | domain kamu |
| `DB_*` | user MySQL yang kamu buat di server |
| `MAIL_*` | Brevo / Mailgun / SES (langkah 3) |
| `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION` | dashboard Midtrans Production (langkah 5) |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Google Cloud Console (langkah 6) |
| `AI_DRIVER`, `ANTHROPIC_API_KEY` | console.anthropic.com (langkah 7) |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT` | `php artisan kasku:vapid` (langkah 8) |
| `OCR_DRIVER`, `TESSERACT_PATH` | instalasi Tesseract (langkah 9) |
| `SUPPORT_EMAIL` | email dukungan kamu |
