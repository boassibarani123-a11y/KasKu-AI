# PWA & mode offline

## Komponen

| Bagian | Lokasi |
|---|---|
| Manifest | `public/manifest.webmanifest` (statis) |
| Ikon | `public/icons/` (192, 512, maskable 512, apple-touch 180) |
| Service worker | sumber `resources/js/sw.js`, dibangun `vite-plugin-pwa` (injectManifest) ke `public/sw.js` saat `npm run build` |
| Registrasi + antrean offline | `resources/js/offline.js` |
| Halaman offline | `resources/views/offline.blade.php` (rute `/offline`) |
| Endpoint sinkron | `POST /transactions/sync` → `OfflineSyncController` |

`public/sw.js` adalah hasil build (di-.gitignore); jalankan `npm run build` saat deploy.
Matikan registrasi SW dengan `PWA_ENABLED=false` (misalnya saat debugging aset).

## Strategi cache

- **Precache:** CSS/JS hasil build, halaman `/offline`, ikon.
- **Halaman HTML aplikasi tidak pernah di-cache.** Isinya data keuangan per user dan token CSRF;
  meng-cache-nya berisiko bocor di perangkat bersama setelah logout. Navigasi selalu ke jaringan,
  jika gagal ditampilkan `/offline`.
- `/offline` dilayani **tanpa sesi/cookie/CSRF** agar salinan yang di-cache tidak membawa data siapa pun.
- POST, `/api/*`, dan webhook tidak disentuh service worker.
- Font Google: cache runtime.

## Antrean input offline

1. Saat offline, form **Catat transaksi** dan form cepat di halaman `/offline` menyimpan transaksi ke
   `localStorage` perangkat (`kasku.offlineQueue.v1`), masing-masing dengan `client_ref` (UUID) dan id user.
2. Saat online dan halaman aplikasi dibuka (atau event `online`), antrean milik user yang sedang login
   dikirim ke `POST /transactions/sync` dengan CSRF token halaman.
3. Server memvalidasi seperti input biasa (FormRequest, kategori harus milik workspace) dan memakai
   `client_ref` (unik per workspace) sehingga pengiriman ulang **tidak membuat duplikat**.
4. Respons 422 menandai item sebagai ditolak (user bisa membuangnya); 401/402/419/5xx menghentikan
   sinkron untuk dicoba lagi nanti.
5. Logout menghapus penanda user di perangkat; antrean user itu menunggu sampai ia masuk lagi dan tidak
   pernah dikirim atas nama user lain.

Kategori dipilih otomatis saat sinkron (aturan kata kunci/AI) bila tidak diisi.

## Menguji

- Installable: buka di Chrome/Edge (https atau localhost) → ikon pasang di address bar.
- Offline: DevTools → Application → Service workers aktif; matikan server/jaringan lalu buka `/dashboard` → tampil halaman offline.
- Sinkron: catat transaksi saat offline, nyalakan lagi koneksi, buka beranda → banner "berhasil disinkronkan".
