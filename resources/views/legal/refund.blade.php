@php($contact = config('kasku.support_email') ?: '[email dukungan]')
<x-legal-page title="Kebijakan Refund">
    <p>KasKu AI menyediakan trial gratis {{ config('billing.trial_days') }} hari agar kamu bisa mencoba semua fitur sebelum membeli akses seumur hidup ({{ rupiah(config('billing.price')) }}).</p>

    <section><h2>1. Kapan refund dapat diajukan</h2>
        <ul>
            <li>Pembayaran terpotong lebih dari sekali untuk akun yang sama (pembayaran ganda).</li>
            <li>Pembayaran berhasil tetapi akses seumur hidup tidak aktif dan tidak dapat kami perbaiki dalam [jangka waktu].</li>
            <li>[Opsional, putuskan pemilik: permintaan dalam [X] hari sejak pembayaran tanpa alasan khusus.]</li>
        </ul>
    </section>

    <section><h2>2. Cara mengajukan</h2>
        <p>Kirim email ke {{ $contact }} dengan menyertakan email akun dan <strong>kode order</strong> (tercantum di halaman status pembayaran). Kami tidak akan pernah meminta password, PIN, atau OTP.</p>
    </section>

    <section><h2>3. Proses</h2>
        <ul>
            <li>Permintaan ditinjau dalam [jumlah] hari kerja.</li>
            <li>Refund dikembalikan melalui metode pembayaran semula sesuai ketentuan Midtrans dan penyedia pembayaran. Lama dana diterima bergantung pada penyedia tersebut.</li>
            <li>Setelah refund disetujui, akses seumur hidup pada akun tersebut dicabut. Data transaksimu tetap tersimpan.</li>
        </ul>
    </section>

    <section><h2>4. Yang tidak dapat direfund</h2>
        <p>[Isi oleh pemilik, misalnya: pelanggaran Syarat Layanan, atau permintaan setelah batas waktu.]</p>
    </section>
</x-legal-page>
