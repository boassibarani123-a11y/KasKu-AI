# KasKu AI sebagai aplikasi di HP (Android & iOS)

KasKu AI adalah aplikasi web (Laravel) dengan PWA. Datanya ada di server, jadi **syarat utama untuk semua cara
di bawah: aplikasi harus online di server ber-HTTPS** (lihat [PRODUKSI.md](PRODUKSI.md) dan [DEPLOY.md](DEPLOY.md)).
Selama aplikasi hanya jalan di laptop (`127.0.0.1:8000`), HP tidak bisa membukanya.

## Cara 1: Pasang sebagai PWA (gratis, Android & iOS)

Sudah didukung tanpa perubahan kode.

- **Android (Chrome):** buka `https://domainmu` → menu ⋮ → **Instal aplikasi** / **Tambahkan ke layar utama**.
- **iPhone/iPad (Safari):** buka `https://domainmu` → tombol **Bagikan** → **Tambah ke Layar Utama**.

Hasilnya: ikon KasKu di layar utama, terbuka layar penuh tanpa bilah browser, animasi pembuka tampil, bisa mencatat
saat offline, dan (Android, iOS 16.4+) bisa menerima notifikasi pengingat.

## Cara 2: File APK Android (gratis, bisa dibagikan langsung)

Membungkus PWA menjadi aplikasi Android (Trusted Web Activity) memakai **PWABuilder**:

1. Buka https://www.pwabuilder.com → isi `https://domainmu` → **Package for stores** → **Android**.
2. Unduh paketnya: berisi file `.apk` (untuk dipasang langsung) dan `.aab` (untuk Play Store), plus `assetlinks.json`.
3. Taruh `assetlinks.json` di server pada `public/.well-known/assetlinks.json` agar bilah alamat browser tidak muncul.
4. Kirim `.apk` ke teman; mereka perlu mengizinkan **Instal dari sumber tidak dikenal**.

Untuk Google Play Store: akun Google Play Console (biaya sekali US$25) lalu unggah `.aab`.

## Cara 3: App Store iOS

Apple tidak mengizinkan memasang file aplikasi sembarangan. Untuk masuk App Store dibutuhkan **Mac + Xcode** dan
**Apple Developer Program (US$99/tahun)**, dan Apple sering menolak aplikasi yang hanya membungkus situs web.
Untuk pemakaian pribadi dan teman, **Cara 1 (PWA lewat Safari) adalah jalur yang disarankan di iOS.**

## Animasi pembuka

`resources/views/partials/splash.blade.php`: dompet tergambar, panah tren naik, bintang berkilau, lalu layar terangkat.

- Tampil sekali setiap aplikasi terpasang dibuka (mode standalone). Di browser biasa tidak tampil agar tidak mengganggu.
- Ketuk layar untuk melewati. Pengaturan "kurangi gerakan" di HP dihormati.
- Pratinjau di browser: buka `/dashboard?splash=1` atau `/login?splash=1`.
- Warna latar manifest (`#6D5BD0`) sama dengan animasi, jadi layar pembuka bawaan Android menyambung mulus.
