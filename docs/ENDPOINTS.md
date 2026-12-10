# Endpoint API KasKu AI

Base URL lokal: `http://localhost:8000/api`. Semua request dan respons memakai JSON.
Kirim header `Accept: application/json`. Endpoint terlindungi memakai token Sanctum:
`Authorization: Bearer <token>`.

> **Akun untuk pengujian (dari seeder):** `demo@kasku.test` / `password` (admin).
> Pendaftaran umum ditutup secara default: `/api/register` membalas `403` kecuali `REGISTRATION_OPEN=true`.
> Akun baru dari register baru bisa mengakses `/api/transactions` setelah emailnya diverifikasi;
> akun yang dibuat admin langsung terverifikasi.

## Ringkasan

| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| POST | `/api/register` | – | Daftar akun, mengembalikan token (hanya bila `REGISTRATION_OPEN=true`) |
| POST | `/api/login` | – | Masuk, mengembalikan token |
| POST | `/api/logout` | Bearer | Mencabut token yang sedang dipakai |
| GET | `/api/user` | Bearer | Profil (termasuk `is_admin`) |
| GET | `/api/transactions` | Bearer + akses | Daftar transaksi (search, filter, pagination) |
| POST | `/api/transactions` | Bearer + akses | Membuat transaksi |
| GET | `/api/transactions/{id}` | Bearer + akses | Detail transaksi |
| PUT | `/api/transactions/{id}` | Bearer + akses | Memperbarui transaksi (boleh sebagian kolom) |
| DELETE | `/api/transactions/{id}` | Bearer + akses | Menghapus transaksi |

"Akses" = email terverifikasi **dan** akun tidak dinonaktifkan admin.

## Kode status

| Kode | Arti |
|---|---|
| 200 / 201 | Berhasil / data dibuat |
| 401 | Token tidak ada atau tidak valid |
| 403 | Email belum terverifikasi, akun dinonaktifkan, atau pendaftaran ditutup |
| 404 | Data tidak ditemukan, **termasuk data milik workspace lain** |
| 422 | Validasi gagal (`errors` per kolom) |
| 429 | Terlalu banyak request (login/daftar: 5/menit per email; API: 60/menit per user) |

## Auth

### POST /api/register
```json
{ "name": "Raka", "email": "raka@example.com", "password": "rahasia123",
  "password_confirmation": "rahasia123", "device_name": "postman" }
```
Respons `201`:
```json
{ "message": "Pendaftaran berhasil. Verifikasi email dulu; ...",
  "token": "1|xxxxxxxx", "token_type": "Bearer",
  "user": { "id": 4, "name": "Raka", "email": "raka@example.com", "email_verified": false,
            "workspace_id": 4, "is_admin": false } }
```

### POST /api/login
```json
{ "email": "demo@kasku.test", "password": "password", "device_name": "postman" }
```
Respons `200`: `{ "message": "Berhasil masuk.", "token": "2|xxxx", "token_type": "Bearer", "user": { ... } }`
Salah kredensial → `422` dengan `errors.email`.

### POST /api/logout
Respons `200`: `{ "message": "Berhasil keluar." }`

## Transaksi

Objek transaksi:
```json
{ "id": 77, "workspace_id": 1, "user_id": 1, "type": "expense", "amount": 15000,
  "amount_formatted": "Rp 15.000", "transaction_date": "2026-12-03", "wallet": "Tunai",
  "note": "Warteg Bahari", "source": "manual",
  "category": { "id": 5, "name": "Makan & minum", "type": "expense" },
  "created_at": "2026-12-03T11:51:57+07:00", "updated_at": "2026-12-03T11:51:57+07:00" }
```

### GET /api/transactions
Query opsional:

| Parameter | Contoh | Keterangan |
|---|---|---|
| `q` | `warteg` | Cari di catatan, dompet, dan nama kategori |
| `type` | `expense` | `income` atau `expense` |
| `category_id` | `5` | Filter kategori |
| `from`, `to` | `2026-12-01` | Rentang tanggal |
| `per_page` | `15` | 1–100, default 15 |
| `page` | `2` | Halaman |

Respons `200`: `{ "data": [ ...transaksi ], "links": { "first", "last", "prev", "next" }, "meta": { "current_page", "per_page", "total", ... } }`

### POST /api/transactions
```json
{ "type": "expense", "amount": 15000, "transaction_date": "2026-12-03",
  "category_id": 5, "wallet": "GoPay", "note": "Warteg Bahari" }
```

| Kolom | Aturan |
|---|---|
| `type` | wajib, `income` / `expense` |
| `amount` | wajib, bilangan bulat rupiah ≥ 1 |
| `transaction_date` | wajib, tanggal `YYYY-MM-DD` |
| `category_id` | opsional, kategori milik workspace sendiri dengan tipe yang sama |
| `wallet` | wajib, teks ≤ 50 karakter (mis. Tunai, GoPay) |
| `note` | opsional, ≤ 255 karakter |

Respons `201`: `{ "data": { ...transaksi }, "message": "Transaksi berhasil dibuat." }`

### GET /api/transactions/{id}
Respons `200`: `{ "data": { ...transaksi } }`. Milik workspace lain → `404 {"message":"Data tidak ditemukan."}`

### PUT /api/transactions/{id}
Kirim kolom yang ingin diubah saja, contoh `{ "amount": 17000, "note": "Warteg + es teh" }`.
Respons `200`: `{ "data": { ... }, "message": "Transaksi berhasil diperbarui." }`

### DELETE /api/transactions/{id}
Respons `200`: `{ "message": "Transaksi berhasil dihapus." }`

## Contoh cURL
```bash
TOKEN=$(curl -s -X POST http://localhost:8000/api/login -H "Accept: application/json" \
  -H "Content-Type: application/json" -d '{"email":"demo@kasku.test","password":"password"}' | jq -r .token)

curl -H "Accept: application/json" -H "Authorization: Bearer $TOKEN" \
  "http://localhost:8000/api/transactions?q=kopi&per_page=5"
```

## Endpoint web kelola akun (khusus admin, sesi login + CSRF)

| Method | Path | Keterangan |
|---|---|---|
| GET | `/admin/users` | Daftar akun + form buat akun |
| POST | `/admin/users` | Buat akun (`name`, `email`, `password` min. 8, `is_admin`); langsung terverifikasi |
| PATCH | `/admin/users/{user}/password` | Reset kata sandi (`password`); token API & sesi lama dicabut |
| PATCH | `/admin/users/{user}/status` | Nonaktifkan / aktifkan kembali (data tetap ada) |
| DELETE | `/admin/users/{user}` | Hapus akun beserta workspace & datanya |

Admin tidak bisa mengubah akunnya sendiri lewat halaman ini, dan tidak punya akses ke transaksi pengguna lain.

## Endpoint web AI (sesi login, bukan bagian API kuliah)

Semua butuh login + email terverifikasi + akun aktif. Endpoint yang memakai model
dibatasi `throttle:ai` (default 6/menit) dan kuota harian (default 20 aksi/user).

| Method | Path | Keterangan |
|---|---|---|
| GET | `/assistant` | Halaman chat asisten |
| POST | `/assistant` | Kirim pertanyaan (JSON, 202; 429 kuota/rate limit; 503 AI mati) |
| GET | `/assistant/messages?ids=1,2` | Polling status balasan |
| DELETE | `/assistant` | Hapus riwayat chat workspace |
| POST | `/ai/insight` | Buat insight AI bulan ini (via queue) |
| GET | `/ai/suggest-category?note=&type=` | Saran kategori dari aturan/koreksi/cache (tanpa model) |
| GET | `/scans/create` | Form unggah foto struk |
| POST | `/scans` | Unggah struk (jpg/png/webp, maks 5 MB) |
| GET | `/scans/{id}` | Hasil scan + form koreksi sebelum disimpan |
| GET | `/scans/{id}/status` | Status JSON untuk polling |
| GET | `/scans/{id}/image` | Gambar struk (hanya workspace pemilik) |

Menyimpan hasil scan memakai `POST /transactions` dengan field tambahan `receipt_scan_id`.
Detail arsitektur: [AI.md](AI.md).

## Endpoint web publik & PWA (bukan bagian API kuliah)

| Method | Path | Keterangan |
|---|---|---|
| GET | `/` | Landing page + demo interaktif (100% di browser, tanpa API) |
| GET | `/kebijakan-privasi`, `/syarat-layanan` | Halaman legal (DRAF, perlu ditinjau) |
| GET | `/offline` | Fallback PWA; dilayani tanpa sesi/cookie karena di-precache |
| POST | `/transactions/sync` | Sinkron transaksi yang dicatat offline (sesi login + CSRF, JSON). Wajib `client_ref` (UUID); idempotent: 201 baru, 200 jika sudah ada |

Detail PWA: [PWA.md](PWA.md).

## Endpoint web impor & laporan (sesi login, bukan bagian API kuliah)

| Method | Path | Keterangan |
|---|---|---|
| GET | `/imports/create` | Form unggah CSV mutasi |
| POST | `/imports` | Unggah CSV (maks 2 MB, 1.000 baris) → redirect ke pratinjau |
| GET | `/imports/{token}` | Pemetaan kolom + pratinjau (duplikat ditandai); query `date, description, amount \| debit+credit, type, positive_as` |
| POST | `/imports/{token}` | Konfirmasi: `selected[]` (indeks baris), `wallet`, + pemetaan |
| DELETE | `/imports/{token}` | Batalkan & hapus file sementara |
| GET | `/reports?month=YYYY-MM` | Laporan bulanan |
| GET | `/reports/export?month=YYYY-MM` atau `?from=&to=` | Unduh CSV (maks 1 tahun) |
| GET | `/reports/pdf?month=YYYY-MM` | Unduh laporan bulanan PDF (throttle 10/menit) |

## Endpoint web keuangan lanjutan (sesi login + CSRF, bukan bagian API kuliah)

| Method | Path | Keterangan |
|---|---|---|
| GET | `/wallets` | Saldo per dompet + riwayat transfer |
| POST / PATCH / DELETE | `/wallets`, `/wallets/{wallet}` | Kelola dompet (`name`, `icon`, `opening_balance`); ganti nama ikut memperbarui transaksi; hapus ditolak bila masih dipakai |
| POST | `/wallets/transfers` | Transfer antar-dompet (`from_wallet_id`, `to_wallet_id`, `amount`, `transfer_date`, `note`) |
| DELETE | `/wallets/transfers/{transfer}` | Hapus transfer |
| GET / POST | `/recurring` | Daftar & buat transaksi rutin (`type`, `amount`, `category_id`, `wallet`, `note`, `frequency`, `month_day`/`weekday`, `start_date`) |
| PATCH | `/recurring/{recurring}/toggle` | Jeda / aktifkan |
| DELETE | `/recurring/{recurring}` | Hapus (transaksi yang sudah tercatat tetap ada) |
| GET / POST | `/goals` | Daftar & buat target tabungan |
| PATCH / DELETE | `/goals/{goal}` | Ubah / hapus target |
| POST | `/goals/{goal}/deposits` | Setor (`direction=in`) atau tarik (`direction=out`) |
| GET | `/settings` | Pengaturan pengingat & tema |
| PATCH | `/settings/reminder` | `reminder_enabled`, `reminder_time` (HH:MM, WIB) |
| POST / DELETE | `/settings/push` | Simpan / cabut langganan push perangkat (`endpoint` https, `keys.p256dh`, `keys.auth`); JSON |
| POST | `/settings/push/test` | Kirim notifikasi uji (throttle 5/menit) |
| GET | `/transactions/create?type=&amount=&note=&category_id=&transaction_date=&wallet=` | Pra-isi formulir (dipakai draf asisten); nilai tidak valid diabaikan |
