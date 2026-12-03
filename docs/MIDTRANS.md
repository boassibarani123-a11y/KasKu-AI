# Pembayaran lifetime dengan Midtrans (sandbox)

## Alur

1. User menekan **Bayar sekarang** di `/upgrade`.
2. Server (`POST /payments`) membuat baris `orders` (status `pending`, nominal dari `config/billing.php`)
   dan meminta **Snap token** ke Midtrans memakai server key. Order pending yang masih berlaku dipakai ulang.
3. Browser membuka popup Snap. Hasil popup (`onSuccess`/`onPending`/`onError`) **hanya** dipakai untuk
   pindah ke halaman status `/payments/{order_code}`. Frontend tidak pernah menandai lunas.
4. Midtrans mengirim **HTTP Notification** ke `POST /payments/midtrans/notification`. Server:
   - memverifikasi `signature_key = SHA512(order_id + status_code + gross_amount + server_key)`;
   - mencocokkan `order_id` dengan `orders.order_code` dan `gross_amount` dengan `orders.amount`;
   - mengunci baris order (`lockForUpdate`) lalu memproses secara idempoten: order `paid` bersifat final,
     notifikasi ganda dibalas `{"status":"duplicate"}` tanpa perubahan;
   - saat `settlement` (atau `capture` + `fraud_status=accept`): `orders.status=paid`, `paid_at`,
     dan `users.lifetime_at=now()` (hanya jika masih kosong).
5. Halaman status membaca status dari database dan memeriksa ulang otomatis tiap 5 detik.
   Tombol **Cek status pembayaran** menanyakan status ke Midtrans **dari server** (Get Status API);
   hasilnya melewati verifikasi signature yang sama. Ini berguna saat webhook tidak bisa menjangkau localhost.

| Status Midtrans | Status order |
|---|---|
| `settlement`, `capture` + `accept` | `paid` |
| `pending`, `capture` + `challenge` | `pending` |
| `deny`, `cancel`, `failure` | `failed` |
| `expire` | `expired` |

Respons webhook: `200` (diproses/diabaikan), `403` signature tidak valid, `404` order tidak dikenal,
`422` nominal tidak cocok.

## Setup sandbox

1. Daftar di <https://dashboard.sandbox.midtrans.com>, buka **Settings → Access Keys**.
2. Isi `.env`:
   ```env
   MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxx
   MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxx
   MIDTRANS_IS_PRODUCTION=false
   ```
3. Agar webhook sampai ke laptop, buka tunnel (mis. `ngrok http 8000`) lalu isi
   **Settings → Payment → Notification URL** dengan `https://<subdomain-ngrok>/payments/midtrans/notification`.
   Tanpa tunnel, tombol **Cek status pembayaran** tetap bisa menyinkronkan status dari server.
4. Bayar memakai simulator sandbox: <https://simulator.sandbox.midtrans.com> (QRIS, VA, GoPay),
   atau kartu uji `4811 1111 1111 1114`, CVV `123`, OTP `112233`, dengan tanggal kedaluwarsa kapan saja di masa depan.

## Menguji webhook manual (tanpa Midtrans)

```bash
KEY=SB-Mid-server-xxxxxxxx; ORDER=KSK-xxxx; AMOUNT=29000.00
SIG=$(printf '%s' "${ORDER}200${AMOUNT}${KEY}" | sha512sum | cut -d' ' -f1)
curl -X POST http://localhost:8000/payments/midtrans/notification -H "Content-Type: application/json" \
  -d "{\"order_id\":\"$ORDER\",\"status_code\":\"200\",\"gross_amount\":\"$AMOUNT\",\"transaction_status\":\"settlement\",\"payment_type\":\"qris\",\"signature_key\":\"$SIG\"}"
```
