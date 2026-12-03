# Fitur AI KasKu

Fitur AI bersifat **tambahan**. Pencatatan, anggaran, laporan, dan API tetap berjalan penuh
saat AI mati, model tidak bisa dihubungi, atau kuota habis.

## Arsitektur

```
Controller / SaveTransaction
   │  (pesan kuota dulu: ai_usage status "queued")
   ▼
Job di queue ──► AiProvider (interface) ──► OllamaProvider | ClaudeProvider | NullProvider
                     ▲
                     └─ JsonModelProvider: prompt sistem tetap, data di blok <data>, validasi skema, retry 1x
```

- **Interface** `App\Services\Ai\Contracts\AiProvider`: `categorize`, `extractReceipt`, `summarize`, `chat`.
  Tidak ada pemanggilan model di luar interface ini.
- **Driver** dipilih lewat `AI_DRIVER` (`ollama` | `claude` | `none`) di `config/ai.php`.
  - `ollama`: endpoint OpenAI-compatible (`OLLAMA_BASE_URL`, `OLLAMA_MODEL`, opsional `OLLAMA_API_KEY`).
  - `claude`: Messages API (`ANTHROPIC_API_KEY`, `ANTHROPIC_MODEL`).
  - `none`: AI dimatikan; tidak ada job model dan tidak ada kuota yang dipakai.
- Semua panggilan berjalan di **queue** (`php artisan queue:work`), dengan timeout (`AI_TIMEOUT`).

## Kategorisasi bertingkat

1. **Koreksi workspace** (`category_corrections`): setiap kali user memilih kategori sendiri,
   teks catatan yang dinormalisasi disimpan sebagai koreksi. Koreksi ini paling dipercaya.
2. **Aturan kata kunci** (`config/ai.php` → `keyword_rules`): dianggap yakin hanya jika tepat satu kategori cocok.
3. **Cache** hasil model per teks (`AI_CACHE_DAYS`, per workspace).
4. **Model**, hanya jika tingkat 1–3 tidak yakin, AI aktif, dan kuota tersedia.
   Output tidak valid setelah 1x retry → kategori **Lainnya** (`categorized_by = fallback`).
   Model tidak bisa dihubungi → transaksi dibiarkan tanpa kategori.

`transactions.categorized_by` mencatat asal kategori (`user`, `rule`, `ai`, `fallback`); di daftar
transaksi kategori otomatis ditandai ikon ✦.

## Scan struk

1. Foto diunggah (jpg/png/webp, maks 5 MB) ke disk privat `storage/app/private/receipts/{workspace}`.
2. **OCR** sebagai layanan terpisah (`OCR_DRIVER`): `tesseract` (CLI lokal), `http` (layanan OCR
   sendiri, misal PaddleOCR: `POST multipart image` → `{"text": "..."}`), atau `none` (fitur scan mati).
3. Model merapikan teks OCR menjadi JSON `{merchant, total, date}`. Jika AI mati/kuota habis/
   output tidak valid, dipakai parser regex cadangan (`ReceiptHeuristics`).
4. User **wajib memeriksa dan mengoreksi** hasil sebelum menyimpan; tidak ada transaksi yang
   tersimpan otomatis. Setelah disimpan, file foto dihapus.

## Insight & chat

- Model hanya menerima **ringkasan agregat** workspace aktif (`AiContextBuilder`): total per
  kategori, perbandingan bulan lalu, 7 hari terakhir, dan anggaran. Tidak ada catatan transaksi,
  nama dompet, nama/email user, atau nomor rekening.
- Panggilan bersifat **stateless**: riwayat chat yang dikirim hanya 6 pesan terakhir workspace yang sama.
- Jika AI gagal, beranda menampilkan **Ringkasan otomatis** berbasis aturan (`InsightFallback`).

## Keamanan

- Model **tidak punya** tool, shell, akses internet, atau memori lintas user.
- **Anti prompt injection**: prompt sistem tetap dan tidak pernah berisi teks user. Teks transaksi/
  struk dikirim sebagai JSON di blok `<data>…</data>` (karakter `<`/`>` di-escape sehingga
  `</data>` palsu tidak bisa menutup blok, karakter kontrol dibuang, panjang dibatasi).
- Output wajib JSON dan **divalidasi skema** (misal kategori harus salah satu dari daftar workspace).
- **Kuota harian** per user (`AI_DAILY_QUOTA`, default 20) dipesan sebelum job dikirim, sehingga
  permintaan beruntun tidak bisa melewati batas. **Rate limit** `AI_PER_MINUTE` (default 6/menit).
- Setiap pemakaian tercatat di `ai_usage` (aksi, status, provider, model, durasi).

## Menjalankan secara lokal

```bash
# 1. Ollama + model kecil
ollama pull qwen2.5:3b
# 2. .env
AI_DRIVER=ollama
OLLAMA_BASE_URL=http://127.0.0.1:11434/v1
OLLAMA_MODEL=qwen2.5:3b
# 3. (opsional) Tesseract untuk scan struk, lalu OCR_DRIVER=tesseract
# 4. Worker queue
php artisan queue:work
```

Test memakai `AI_DRIVER=none`, `OCR_DRIVER=none`, dan `Http::fake()`; tidak ada panggilan jaringan nyata.

## Draf transaksi dari chat

Pesan seperti "catat makan siang 25rb", "tadi beli bensin 20 ribu pakai gopay", atau "catat gaji 4,5jt"
diubah menjadi **draf** oleh `TransactionDraftParser` (aturan, tanpa model). Bila kalimatnya tidak jelas,
model hanya dipakai untuk mengenali niat (`jenis: "catat"`); nominal, tanggal, dompet, dan catatan tetap
diambil parser dari kalimat user, bukan dari jawaban model. Kategori disarankan oleh `CategorySuggester`.

Draf disimpan di `ai_messages.meta` dan tampil sebagai kartu dengan tombol **Buka formulir & simpan**
(`/transactions/create?...`). Tidak ada transaksi yang tersimpan sampai user menekan Simpan; model tetap
tidak punya tool atau akses tulis.
