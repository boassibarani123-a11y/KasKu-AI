@php($contact = config('kasku.support_email') ?: '[email dukungan]')
<x-legal-page title="Kebijakan Privasi">
    <p>Kebijakan ini menjelaskan data apa yang dikumpulkan KasKu AI ("kami"), untuk apa dipakai, dan pilihan yang kamu miliki. Pengelola layanan: <strong>[nama pemilik / badan usaha]</strong>.</p>

    <section><h2>1. Data yang kami kumpulkan</h2>
        <ul>
            <li><strong>Akun:</strong> nama, alamat email, password (disimpan dalam bentuk hash), atau ID akun Google bila masuk dengan Google, serta foto profil Google.</li>
            <li><strong>Data keuangan yang kamu masukkan:</strong> transaksi (nominal, tanggal, kategori, nama dompet, catatan), kategori, dan anggaran.</li>
            <li><strong>Foto struk</strong> yang kamu unggah untuk dibaca. Foto dihapus setelah transaksi disimpan; teks hasil OCR disimpan bersama data scan.</li>
            <li><strong>Riwayat Asisten AI</strong> (pertanyaan dan jawaban) serta log pemakaian AI (jenis aksi, waktu, status) untuk kuota harian.</li>
            <li><strong>Data pembayaran:</strong> kode order, nominal, status, dan metode pembayaran dari Midtrans. Kami <strong>tidak</strong> menerima atau menyimpan nomor kartu.</li>
            <li><strong>Data teknis:</strong> alamat IP, jenis browser, dan cookie sesi yang diperlukan agar kamu tetap masuk.</li>
        </ul>
        <p>Kami <strong>tidak pernah</strong> meminta atau menyimpan password, PIN, OTP, atau kredensial bank/e-wallet apa pun.</p>
    </section>

    <section><h2>2. Cara kami memakai data</h2>
        <ul>
            <li>Menjalankan fitur pencatatan, laporan, anggaran, dan sinkronisasi.</li>
            <li>Fitur AI: kategori otomatis memakai teks catatan transaksi; scan struk memakai teks OCR struk; insight dan chat hanya memakai <strong>ringkasan angka per kategori</strong>, tanpa catatan, nama dompet, atau identitasmu.</li>
            <li>Memproses pembayaran dan mengaktifkan akses seumur hidup.</li>
            <li>Mengirim email penting terkait akun (verifikasi, reset password).</li>
            <li>Keamanan: mencegah penyalahgunaan, rate limit, dan audit.</li>
        </ul>
        <p>Kami tidak menjual data pribadimu dan tidak memakainya untuk iklan.</p>
    </section>

    <section><h2>3. Pihak ketiga yang memproses data</h2>
        <ul>
            <li><strong>Penyedia model AI:</strong> [server sendiri (Ollama) / Anthropic (Claude) — pilih sesuai konfigurasi produksi]. Bila memakai penyedia eksternal, potongan data di poin 2 dikirim ke penyedia tersebut untuk diproses.</li>
            <li><strong>Midtrans</strong> untuk pembayaran.</li>
            <li><strong>Google</strong> bila kamu memilih masuk dengan Google.</li>
            <li><strong>Penyedia hosting & email:</strong> [isi nama penyedia].</li>
        </ul>
    </section>

    <section><h2>4. Penyimpanan & keamanan</h2>
        <p>Data disimpan di [lokasi server]. Data tiap workspace dipisahkan secara logis, akses dibatasi otorisasi per pengguna, dan koneksi memakai HTTPS. Tidak ada sistem yang 100% aman; bila terjadi insiden yang berdampak pada datamu, kami akan memberi tahu sesuai ketentuan yang berlaku.</p>
    </section>

    <section><h2>5. Hak kamu</h2>
        <ul>
            <li>Melihat dan mengubah data akun di halaman Profil.</li>
            <li>Menghapus akun beserta datanya dari halaman Profil. Penghapusan bersifat permanen.</li>
            <li>Meminta salinan data atau mengajukan pertanyaan melalui {{ $contact }}.</li>
        </ul>
        <p>[Tinjau kesesuaian dengan UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi, termasuk dasar pemrosesan dan masa retensi.]</p>
    </section>

    <section><h2>6. Retensi</h2>
        <p>Data disimpan selama akunmu aktif. Log pemakaian AI dan data pembayaran dapat disimpan [jangka waktu] untuk keperluan audit dan kewajiban hukum.</p>
    </section>

    <section><h2>7. Perubahan kebijakan</h2>
        <p>Kami dapat memperbarui kebijakan ini. Perubahan penting akan diumumkan di aplikasi atau lewat email.</p>
    </section>
</x-legal-page>
