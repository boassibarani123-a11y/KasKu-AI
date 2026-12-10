@php($contact = config('kasku.support_email') ?: '[email dukungan]')
<x-legal-page title="Syarat Layanan">
    <p>Dengan memakai KasKu AI, kamu menyetujui syarat berikut. KasKu AI adalah aplikasi untuk pemakaian pribadi yang dikelola oleh <strong>[nama pemilik]</strong>; akun hanya dibuatkan oleh admin dan tidak dipungut biaya.</p>

    <section><h2>1. Akun</h2>
        <ul>
            <li>Akun dibuat oleh admin. Jaga kerahasiaan kata sandimu dan segera ganti kata sandi awal di halaman Profil.</li>
            <li>Akun bersifat pribadi dan tidak boleh dipinjamkan ke orang lain.</li>
            <li>Admin dapat menonaktifkan atau menghapus akun, misalnya bila akun tidak lagi dipakai atau melanggar syarat ini.</li>
        </ul>
    </section>

    <section><h2>2. Layanan</h2>
        <ul>
            <li>KasKu AI disediakan gratis untuk pemakaian pribadi, tanpa langganan atau pembayaran.</li>
            <li>Fitur dapat berubah, bertambah, atau dihapus seiring pengembangan. Batas pemakaian AI (misalnya {{ config('ai.daily_quota') }} aksi per hari) dapat disesuaikan untuk menjaga layanan tetap berjalan.</li>
            <li>Bila layanan akan dihentikan, pengguna akan diberi tahu lebih dulu agar bisa mengekspor datanya (CSV/PDF di menu Laporan).</li>
        </ul>
    </section>

    <section><h2>3. Pemakaian yang dilarang</h2>
        <ul>
            <li>Mencoba mengakses data pengguna lain atau mengganggu keamanan sistem.</li>
            <li>Penyalahgunaan fitur AI, termasuk upaya memanipulasi model atau melewati batas pemakaian.</li>
            <li>Memakai layanan untuk aktivitas yang melanggar hukum.</li>
        </ul>
    </section>

    <section><h2>4. Fitur AI dan informasi keuangan</h2>
        <p>Kategori otomatis, hasil scan struk, insight, dan jawaban Asisten AI dibuat secara otomatis dan <strong>bisa keliru</strong>. Selalu periksa sebelum menyimpan. KasKu AI adalah alat pencatatan, <strong>bukan</strong> penasihat keuangan, investasi, atau pajak.</p>
    </section>

    <section><h2>5. Data kamu</h2>
        <p>Data yang kamu masukkan tetap milikmu. Pemrosesan data dijelaskan di <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>.</p>
    </section>

    <section><h2>6. Ketersediaan & tanggung jawab</h2>
        <p>Layanan disediakan "sebagaimana adanya". Kami berupaya menjaga layanan tetap tersedia, tetapi tidak menjamin bebas gangguan. [Batasan tanggung jawab: tentukan bersama penasihat hukum.]</p>
    </section>

    <section><h2>7. Penghentian akun</h2>
        <p>Kamu dapat menghapus akunmu sendiri kapan saja dari halaman Profil. Admin dapat menonaktifkan akun yang melanggar syarat ini.</p>
    </section>

    <section><h2>8. Hukum yang berlaku & kontak</h2>
        <p>Syarat ini tunduk pada hukum Republik Indonesia. Pertanyaan: {{ $contact }}.</p>
    </section>
</x-legal-page>
