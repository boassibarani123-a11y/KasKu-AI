{{-- Petunjuk "Pasang aplikasi" bila browser tidak menyediakan dialog instal (iPhone, atau Chrome yang belum menawarkan). --}}
<div x-data x-show="$store.install.sheet" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center"
     @keydown.escape.window="$store.install.sheet = false" role="dialog" aria-modal="true" aria-labelledby="install-title">
    <div class="absolute inset-0 bg-black/40" @click="$store.install.sheet = false"
         x-show="$store.install.sheet" x-transition.opacity></div>
    <section class="relative w-full sm:max-w-md bg-surface rounded-t-3xl sm:rounded-3xl p-xl pb-[calc(env(safe-area-inset-bottom)+24px)] flex flex-col gap-lg shadow-lg"
             x-show="$store.install.sheet" x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="translate-y-full sm:translate-y-0 sm:opacity-0" x-transition:enter-end="translate-y-0 sm:opacity-100">
        <header class="flex items-center gap-md">
            <img src="/icons/icon-192.png" alt="" width="48" height="48" class="w-12 h-12 rounded-xl shadow-sm">
            <div class="flex-1 min-w-0">
                <h2 id="install-title" class="text-title-lg text-on-surface">Pasang KasKu di HP</h2>
                <p class="text-body-md text-muted">Ikon di layar utama, layar penuh, bisa mencatat saat offline.</p>
            </div>
            <button type="button" class="btn-icon" @click="$store.install.sheet = false" aria-label="Tutup">
                <x-icon name="close" class="text-[22px]" />
            </button>
        </header>

        {{-- iPhone/iPad Safari --}}
        <ol x-show="$store.install.platform === 'ios-safari'" class="flex flex-col gap-md text-body-md text-on-surface">
            <li class="flex items-center gap-md"><span class="install-step">1</span><span>Ketuk tombol <strong>Bagikan</strong> <x-icon name="ios_share" class="text-[20px] align-middle text-primary" /> di bilah bawah Safari.</span></li>
            <li class="flex items-center gap-md"><span class="install-step">2</span><span>Gulir ke bawah, pilih <strong>Tambah ke Layar Utama</strong> <x-icon name="add_box" class="text-[20px] align-middle text-primary" />.</span></li>
            <li class="flex items-center gap-md"><span class="install-step">3</span><span>Ketuk <strong>Tambah</strong> di kanan atas. Ikon KasKu muncul di layar utama.</span></li>
        </ol>

        {{-- iPhone tapi bukan Safari --}}
        <div x-show="$store.install.platform === 'ios-other'" class="flex flex-col gap-sm text-body-md text-on-surface">
            <p>Di iPhone, aplikasi web hanya bisa dipasang lewat <strong>Safari</strong>.</p>
            <p class="text-muted">Salin alamat ini, buka di Safari, lalu ketuk <strong>Bagikan → Tambah ke Layar Utama</strong>.</p>
            <button type="button" class="btn-secondary self-start" x-data="{ copied: false }"
                    @click="navigator.clipboard?.writeText(location.origin); copied = true; setTimeout(() => copied = false, 2000)">
                <x-icon name="content_copy" class="text-[18px]" /><span x-text="copied ? 'Tersalin' : location.host"></span>
            </button>
        </div>

        {{-- Android tanpa dialog instal --}}
        <ol x-show="$store.install.platform === 'android'" class="flex flex-col gap-md text-body-md text-on-surface">
            <li class="flex items-center gap-md"><span class="install-step">1</span><span>Ketuk menu <strong>⋮</strong> di kanan atas Chrome.</span></li>
            <li class="flex items-center gap-md"><span class="install-step">2</span><span>Pilih <strong>Instal aplikasi</strong> atau <strong>Tambahkan ke layar utama</strong>.</span></li>
            <li class="flex items-center gap-md"><span class="install-step">3</span><span>Ketuk <strong>Instal</strong>. KasKu muncul di daftar aplikasi.</span></li>
        </ol>

        {{-- Komputer --}}
        <p x-show="$store.install.platform === 'desktop'" class="text-body-md text-on-surface">
            Di Chrome atau Edge, klik ikon <strong>Instal</strong> <x-icon name="install_desktop" class="text-[20px] align-middle text-primary" /> di ujung kanan kolom alamat, lalu pilih <strong>Instal</strong>.
        </p>

        <button type="button" class="btn-primary" @click="$store.install.sheet = false">Mengerti</button>
    </section>
</div>
