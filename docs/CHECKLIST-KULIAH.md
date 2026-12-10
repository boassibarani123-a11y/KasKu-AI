# Checklist ketentuan tugas akhir Laravel

| # | Ketentuan | Status | Bukti |
|---|---|---|---|
| 1 | Laravel Breeze (login/register) | ✅ | `routes/auth.php`, `resources/views/auth/*`, test `tests/Feature/Auth/*`. Halaman register tetap ada; aktifkan dengan `REGISTRATION_OPEN=true` (default ditutup, akun dibuat admin) |
| 2 | Hanya user login yang boleh akses fitur utama | ✅ | Grup middleware `auth`, `verified` (+ akun aktif) di `routes/web.php`; API `auth:sanctum` |
| 3 | Entitas utama `transactions` ≥ 4 kolom data + `user_id` + timestamps | ✅ | Migrasi `2026_12_03_100200_create_transactions_table.php`: `type`, `amount`, `transaction_date`, `wallet`, `note`, `category_id`, `source` + `user_id` + `timestamps` (`user_id` tetap ada di samping `workspace_id`) |
| 4 | CRUD lengkap (index, create, store, edit, update, destroy) | ✅ | `TransactionController`, `Route::resource('transactions')`, test `TransactionCrudTest` |
| 5 | Index punya search bar + pagination | ✅ | `resources/views/transactions/index.blade.php` (cari catatan/dompet/kategori, filter tipe/kategori/tanggal, 15 per halaman) |
| 6 | Tampilan rapi dengan layout Tailwind Breeze | ✅ | `resources/views/layouts/app.blade.php`, desain dari `design/` |
| 7 | API `GET/POST /api/transactions`, `GET/PUT/DELETE /api/transactions/{id}` | ✅ | `routes/api.php`, `Api\TransactionController`, test `TransactionApiTest` |
| 8 | Laporan PDF: judul, deskripsi, ERD, screenshot, daftar endpoint | 📝 bahan siap | [ERD.md](ERD.md) (Mermaid), [ENDPOINTS.md](ENDPOINTS.md), README (judul & deskripsi). Screenshot diambil dari aplikasi yang berjalan |

## Data untuk laporan

- **Judul**: KasKu AI — Aplikasi Pencatat Keuangan Pribadi Berbasis AI
- **Deskripsi singkat**: lihat bagian awal [README](../README.md).
- **ERD**: render blok Mermaid di [ERD.md](ERD.md) (GitHub, VS Code + ekstensi Mermaid, atau https://mermaid.live) lalu tempel sebagai gambar.
- **Screenshot yang disarankan**: landing, login, beranda, daftar transaksi (dengan pencarian), form tambah/edit, hapus (dialog konfirmasi), laporan, contoh respons API (Postman/cURL).
- **Daftar endpoint API**: tabel di [ENDPOINTS.md](ENDPOINTS.md).

## Cara cepat mencoba API

```bash
TOKEN=$(curl -s -X POST http://localhost:8000/api/login -H "Accept: application/json" \
  -H "Content-Type: application/json" -d '{"email":"demo@kasku.test","password":"password"}' | jq -r .token)

curl -H "Accept: application/json" -H "Authorization: Bearer $TOKEN" http://localhost:8000/api/transactions
```
