@php($contact = config('kasku.support_email') ?: '[email dukungan]')
<x-legal-page title="Syarat Layanan">
    <p>Dengan mendaftar atau memakai KasKu AI, kamu menyetujui syarat berikut. Layanan dikelola oleh <strong>[nama pemilik / badan usaha]</strong>.</p>

    <section><h2>1. Akun</h2>
        <ul>
            <li>Kamu wajib memberikan email yang valid dan menjaga kerahasiaan password.</li>
            <li>Satu orang hanya berhak atas satu masa trial. Pembuatan akun berulang untuk memperpanjang trial dapat dibatasi.</li>
            <li>[Usia minimum pengguna: isi sesuai keputusan pemilik.]</li>
        </ul>
    </section>

    <section><h2>2. Trial dan akses seumur hidup</h2>
        <ul>
            <li>Trial gratis selama {{ config('billing.trial_days') }} hari dimulai setelah email terverifikasi.</li>
            <li>Akses seumur hidup dibeli dengan sekali bayar sebesar {{ rupiah(config('billing.price')) }} (harga dapat berubah untuk pembelian baru).</li>
            <li><strong>Definisi "seumur hidup":</strong> akses ke fitur KasKu AI untuk akun pembeli <strong>selama layanan KasKu AI beroperasi</strong>, bukan seumur hidup pembeli. Lisensi tidak dapat dipindahtangankan.</li>
            <li>Bila layanan akan dihentikan, kami akan memberi pemberitahuan setidaknya [jangka waktu] sebelumnya dan menyediakan cara mengekspor datamu.</li>
            <li>Fitur dapat berubah, bertambah, atau dihapus seiring pengembangan. Batas pemakaian AI (misalnya {{ config('ai.daily_quota') }} aksi per hari) dapat disesuaikan untuk menjaga layanan tetap berjalan.</li>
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
        <p>Kamu dapat menghapus akun kapan saja. Kami dapat menangguhkan akun yang melanggar syarat ini setelah [prosedur pemberitahuan].</p>
    </section>

    <section><h2>8. Hukum yang berlaku & kontak</h2>
        <p>Syarat ini tunduk pada hukum Republik Indonesia. Pertanyaan: {{ $contact }}.</p>
    </section>
</x-legal-page>
