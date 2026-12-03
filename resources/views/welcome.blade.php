@php
    $price = rupiah(config('billing.price'));
    $trialDays = config('billing.trial_days');
    $quota = config('ai.daily_quota');
    $ctaUrl = auth()->check() ? route('dashboard') : route('register');
    $features = [
        ['icon' => 'auto_awesome', 'ai' => true, 'title' => 'Kategori otomatis', 'text' => 'Ketik "Warteg" atau "Gojek", kategori langsung ditebak. Makin sering kamu koreksi, makin pintar tebakannya.'],
        ['icon' => 'receipt_long', 'ai' => false, 'title' => 'Scan struk', 'text' => 'Foto struk Indomaret atau kafe. Nama toko, total, dan tanggal terbaca, lalu kamu periksa sebelum disimpan.'],
        ['icon' => 'insights', 'ai' => true, 'title' => 'Insight & Asisten AI', 'text' => 'Dapat ringkasan saat pos makan mulai naik atau anggaran hampir habis, dan tanya pola borosmu kapan saja.'],
        ['icon' => 'savings', 'ai' => false, 'title' => 'Anggaran bulanan', 'text' => 'Atur batas per kategori dan lihat progresnya. Peringatan muncul saat pemakaian mendekati batas.'],
        ['icon' => 'install_mobile', 'ai' => false, 'title' => 'Pasang di HP (PWA)', 'text' => 'Tambahkan ke layar utama tanpa Play Store. Tetap bisa mencatat saat sinyal hilang, lalu tersinkron otomatis.'],
        ['icon' => 'lock', 'ai' => false, 'title' => 'Privat per workspace', 'text' => 'Datamu terpisah dari pengguna lain. Kami tidak pernah meminta atau menyimpan kredensial bank/e-wallet.'],
    ];
    $faqs = [
        ['q' => 'Apakah harus menghubungkan rekening bank?', 'a' => 'Tidak. Kamu mencatat manual atau memfoto struk. KasKu AI tidak pernah meminta password, PIN, atau kredensial bank/e-wallet.'],
        ['q' => 'Apakah dataku aman setelah masa trial habis?', 'a' => 'Ya. Catatanmu tetap tersimpan dan bisa diakses lagi begitu kamu membeli akses seumur hidup.'],
        ['q' => 'Apa arti "seumur hidup"?', 'a' => 'Sekali bayar untuk akses selama layanan KasKu AI beroperasi, tanpa tagihan bulanan. Detailnya ada di Syarat Layanan.'],
        ['q' => 'Metode pembayaran apa saja?', 'a' => 'Pembayaran diproses Midtrans: QRIS, e-wallet, virtual account, dan metode lain yang tersedia di halaman pembayaran.'],
        ['q' => 'Apakah AI membaca semua catatanku?', 'a' => 'Tidak. Untuk insight dan chat, AI hanya menerima ringkasan angka per kategori, tanpa catatan, nama dompet, atau identitasmu.'],
        ['q' => 'Bisa dipakai di HP tanpa install dari Play Store?', 'a' => 'Bisa. KasKu AI adalah Progressive Web App yang bisa dipasang langsung dari browser ke layar utama.'],
    ];
@endphp
<x-public-layout title="Pencatat keuangan pribadi berbasis AI">
    {{-- Hero + demo interaktif --}}
    <section class="max-w-5xl mx-auto px-lg pt-3xl pb-section">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3xl items-center">
            <div class="lg:col-span-6 flex flex-col gap-lg">
                <div class="inline-flex items-center gap-xs self-start px-md py-xs rounded-full bg-ai-surface border border-ai-border text-on-ai-surface">
                    <x-icon name="auto_awesome" fill class="text-[16px] text-ai-accent" />
                    <span class="text-label-sm">Asisten keuangan pribadi berbasis AI</span>
                </div>
                <h1 class="text-display-lg-mobile lg:text-display-lg text-on-background text-balance">Tahu ke mana uangmu pergi, tanpa ribet.</h1>
                <p class="text-body-lg text-muted text-pretty max-w-prose">
                    Catat pengeluaran harian dari warteg sampai uang kos dalam hitungan detik. Scan struk, kategori rapi otomatis, dan tanya AI kapan saja.
                </p>
                <div class="flex flex-wrap items-center gap-md pt-xs">
                    <a href="{{ $ctaUrl }}" class="btn-primary px-xl text-label-lg">{{ auth()->check() ? 'Buka aplikasi' : "Coba gratis {$trialDays} hari" }}</a>
                    <a href="#demo-interaktif" class="btn-secondary px-xl text-label-lg">
                        <x-icon name="play_circle" class="text-[18px] text-primary" />Coba demo
                    </a>
                </div>
                <p class="text-label-sm text-muted">Trial {{ $trialDays }} hari setelah email terverifikasi, tanpa kartu kredit.</p>
            </div>

            <div id="demo-interaktif" class="lg:col-span-6 flex flex-col gap-sm scroll-mt-24" x-data="kaskuDemo">
                <div class="flex items-center justify-between px-xs">
                    <span class="inline-flex items-center gap-xs text-label-md text-primary">
                        <x-icon name="touch_app" class="text-[18px]" />Coba demo langsung di sini
                    </span>
                    <span class="text-label-sm text-muted">Data contoh, tidak disimpan</span>
                </div>

                <div class="bg-surface border border-border rounded-xl overflow-hidden neu-raised">
                    <div class="hidden lg:flex items-center justify-between px-lg py-sm bg-surface-subtle border-b border-border">
                        <div class="flex items-center gap-xs" aria-hidden="true">
                            <span class="w-2.5 h-2.5 rounded-full bg-border"></span><span class="w-2.5 h-2.5 rounded-full bg-border"></span><span class="w-2.5 h-2.5 rounded-full bg-border"></span>
                        </div>
                        <span class="text-label-sm text-muted bg-surface border border-border px-md py-xs rounded-sm">kasku · beranda (demo)</span>
                        <button type="button" @click="reset()" class="text-label-sm text-primary hover:underline">Ulang demo</button>
                    </div>
                    <div class="lg:hidden flex items-center justify-between px-lg py-sm bg-surface-subtle border-b border-border">
                        <span class="text-label-sm text-on-surface amount">09:41</span>
                        <span class="w-16 h-1.5 rounded-full bg-border" aria-hidden="true"></span>
                        <button type="button" @click="reset()" class="text-label-sm text-primary">Ulang</button>
                    </div>

                    <div class="bg-background p-lg flex flex-col gap-md">
                        <div class="grid grid-cols-3 gap-xs bg-surface-subtle p-xs rounded-md border border-border" role="tablist" aria-label="Bagian demo">
                            <template x-for="t in tabs" :key="t.id">
                                <button type="button" role="tab" :aria-selected="tab === t.id" @click="tab = t.id"
                                        class="min-h-[44px] px-sm rounded-sm text-label-sm font-semibold transition"
                                        :class="tab === t.id ? 'bg-surface text-on-surface border border-border neu-raised' : 'text-on-surface-subtle'"
                                        x-text="t.label"></button>
                            </template>
                        </div>

                        {{-- Ringkasan --}}
                        <div x-show="tab === 'ringkasan'" class="flex flex-col gap-md" role="tabpanel">
                            <div class="bg-surface border border-border rounded-lg p-lg flex flex-col gap-xs">
                                <span class="text-label-sm text-muted">Saldo bulan ini (Keuangan Raka)</span>
                                <span class="text-metric-lg amount" :class="balance < 0 ? 'text-expense' : 'text-on-surface'" x-text="rp(balance)"></span>
                                <div class="grid grid-cols-2 gap-sm pt-sm mt-xs border-t border-border">
                                    <div><span class="text-label-sm text-muted block">Pemasukan</span><span class="text-title-md text-on-income-soft amount" x-text="'+' + rp(income)"></span></div>
                                    <div><span class="text-label-sm text-muted block">Pengeluaran</span><span class="text-title-md text-expense amount" x-text="'-' + rp(expense)"></span></div>
                                </div>
                            </div>

                            <div class="bg-surface border border-border rounded-lg p-lg flex items-center gap-lg">
                                <div class="relative w-24 h-24 shrink-0 rounded-full transition-[background] duration-500" role="img" aria-label="Grafik pengeluaran per kategori (demo)"
                                     :style="'background: ' + donut">
                                    <div class="absolute inset-[14px] rounded-full bg-surface flex flex-col items-center justify-center">
                                        <span class="text-label-sm text-muted">Keluar</span>
                                        <span class="text-label-md text-on-surface amount" x-text="short(expense)"></span>
                                    </div>
                                </div>
                                <ul class="flex-1 flex flex-col gap-xs min-w-0">
                                    <template x-for="s in segments.slice(0, 4)" :key="s.name">
                                        <li class="flex items-center justify-between gap-sm text-label-md">
                                            <span class="flex items-center gap-xs min-w-0"><span class="w-2.5 h-2.5 rounded-full shrink-0" :style="'background:' + s.color"></span><span class="truncate" x-text="s.name"></span></span>
                                            <span class="amount" x-text="Math.round(s.percent) + '%'"></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>

                            <div class="bg-ai-surface border border-ai-border rounded-lg p-md flex items-start gap-sm" aria-live="polite">
                                <x-icon name="auto_awesome" fill class="text-[20px] text-ai-accent shrink-0" />
                                <p class="text-body-md text-on-ai-surface"><span x-text="insight"></span> <span class="text-label-sm opacity-75">(contoh insight)</span></p>
                            </div>
                        </div>

                        {{-- Transaksi + form tambah --}}
                        <div x-show="tab === 'transaksi'" x-cloak class="flex flex-col gap-sm" role="tabpanel">
                            <form @submit.prevent="add()" class="bg-surface border border-border rounded-lg p-md flex flex-col gap-sm">
                                <div class="grid grid-cols-2 gap-xs bg-surface-subtle p-xs rounded-md border border-border">
                                    <button type="button" @click="form.type = 'expense'" class="min-h-[36px] rounded-sm text-label-sm font-semibold" :class="form.type === 'expense' ? 'bg-surface text-expense border border-border' : 'text-on-surface-subtle'">Pengeluaran</button>
                                    <button type="button" @click="form.type = 'income'" class="min-h-[36px] rounded-sm text-label-sm font-semibold" :class="form.type === 'income' ? 'bg-surface text-income border border-border' : 'text-on-surface-subtle'">Pemasukan</button>
                                </div>
                                <div class="grid grid-cols-5 gap-xs">
                                    <label class="sr-only" for="demo-note">Catatan</label>
                                    <input id="demo-note" x-model="form.note" maxlength="40" placeholder="Mis. Kopi Kenangan" class="field col-span-3 min-h-[44px] px-md text-body-md">
                                    <label class="sr-only" for="demo-amount">Nominal</label>
                                    <input id="demo-amount" x-model="form.amount" @input="form.amount = fmtInput(form.amount)" inputmode="numeric" placeholder="25.000" class="field col-span-2 min-h-[44px] px-md text-body-md amount">
                                </div>
                                <p x-show="form.note.trim().length > 1" class="text-label-sm text-on-ai-surface inline-flex items-center gap-xs">
                                    <x-icon name="auto_awesome" fill class="text-[14px] text-ai-accent" />Tebakan kategori: <strong x-text="guess(form.note, form.type)"></strong>
                                </p>
                                <p x-show="error" x-text="error" class="text-label-sm text-expense"></p>
                                <button type="submit" class="btn-primary min-h-[44px] w-full">Tambah transaksi demo</button>
                            </form>
                            <div class="flex flex-wrap gap-xs">
                                <template x-for="q in quick" :key="q.note">
                                    <button type="button" @click="addQuick(q)" class="chip text-label-sm" x-text="'+ ' + q.note"></button>
                                </template>
                            </div>
                            <div class="bg-surface border border-border rounded-lg divide-y divide-border max-h-[240px] overflow-y-auto">
                                <template x-for="tx in items.slice().reverse()" :key="tx.id">
                                    <div class="p-md flex items-center justify-between gap-sm">
                                        <div class="min-w-0">
                                            <p class="text-title-md text-on-surface truncate" x-text="tx.note"></p>
                                            <p class="text-label-sm text-muted" x-text="tx.category + (tx.isNew ? ' · baru' : '')"></p>
                                        </div>
                                        <span class="text-title-md amount shrink-0" :class="tx.type === 'income' ? 'text-on-income-soft' : 'text-expense'" x-text="(tx.type === 'income' ? '+' : '-') + rp(tx.amount)"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Tanya AI (jawaban contoh, tanpa memanggil AI) --}}
                        <div x-show="tab === 'ai'" x-cloak class="flex flex-col gap-sm" role="tabpanel">
                            <div class="bg-surface border border-border rounded-lg p-md flex flex-col gap-sm min-h-[160px]" aria-live="polite">
                                <template x-if="!chat.length">
                                    <p class="text-body-md text-muted">Pilih pertanyaan di bawah untuk melihat contoh jawaban asisten.</p>
                                </template>
                                <template x-for="(m, i) in chat" :key="i">
                                    <div :class="m.role === 'user' ? 'self-end bg-primary text-on-primary' : 'bg-ai-surface border border-ai-border text-on-ai-surface'" class="px-md py-sm rounded-md text-body-md max-w-[90%]" x-text="m.text"></div>
                                </template>
                            </div>
                            <div class="flex flex-wrap gap-xs">
                                <template x-for="q in questions" :key="q">
                                    <button type="button" @click="ask(q)" class="chip text-label-sm" x-text="q"></button>
                                </template>
                            </div>
                            <p class="text-label-sm text-muted">Jawaban di demo adalah contoh yang sudah ditulis. Di aplikasi, asisten menjawab dari ringkasan datamu sendiri.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Fitur --}}
    <section id="fitur" class="max-w-5xl mx-auto px-lg py-section border-t border-border scroll-mt-20">
        <div class="max-w-xl mb-2xl">
            <h2 class="text-headline-lg-mobile lg:text-headline-lg text-on-background mb-sm">Dibuat untuk ritme anak kuliah dan pekerja muda</h2>
            <p class="text-body-md text-muted">Fitur yang bikin mencatat keuangan terasa ringan setiap hari.</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-lg items-stretch">
            @foreach ($features as $f)
                <article class="card p-xl flex flex-col gap-md h-full">
                    <span class="w-11 h-11 rounded-md inline-flex items-center justify-center {{ $f['ai'] ? 'bg-ai-surface border border-ai-border text-ai-accent' : 'bg-primary-soft text-on-primary-soft' }}">
                        <x-icon :name="$f['icon']" :fill="$f['ai']" class="text-[22px]" />
                    </span>
                    <h3 class="text-title-lg text-on-surface">{{ $f['title'] }}</h3>
                    <p class="text-body-md text-muted">{{ $f['text'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Cara kerja --}}
    <section id="cara-kerja" class="max-w-5xl mx-auto px-lg py-section border-t border-border scroll-mt-20">
        <div class="max-w-xl mb-2xl">
            <h2 class="text-headline-lg-mobile lg:text-headline-lg text-on-background mb-sm">Cara kerja dalam 3 langkah</h2>
            <p class="text-body-md text-muted">Mulai dalam kurang dari 2 menit, tanpa menghubungkan rekening bank.</p>
        </div>
        <ol class="grid grid-cols-1 md:grid-cols-3 gap-lg">
            @foreach ([
                ['Daftar & verifikasi email', "Buat akun dengan email atau Google. Trial {$trialDays} hari dimulai setelah email terverifikasi, kategori default langsung siap."],
                ['Catat atau scan struk', 'Input cepat lewat tombol +, foto struk belanja, bahkan saat offline.'],
                ['Pantau dan tanya AI', 'Lihat grafik pengeluaran, atur anggaran, dan tanyakan pola boros ke Asisten AI.'],
            ] as $i => [$title, $text])
                <li class="card p-xl flex flex-col gap-sm">
                    <span class="text-label-md text-primary">Langkah {{ $i + 1 }}</span>
                    <h3 class="text-title-lg text-on-surface">{{ $title }}</h3>
                    <p class="text-body-md text-muted">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Harga --}}
    <section id="harga" class="max-w-5xl mx-auto px-lg py-section border-t border-border scroll-mt-20">
        <div class="max-w-md mx-auto card p-2xl flex flex-col gap-lg">
            <div class="flex flex-col gap-xs">
                <span class="inline-flex self-start px-md py-xs rounded-full bg-primary-soft text-on-primary-soft text-label-sm">Sekali bayar</span>
                <h2 class="text-headline-md text-on-background mt-xs">Bayar sekali, pakai seterusnya</h2>
                <p class="text-body-md text-muted">Tidak ada tagihan bulanan yang diam-diam memotong saldomu.</p>
            </div>
            <p class="text-display-lg-mobile text-primary amount">{{ $price }}</p>
            <ul class="flex flex-col gap-sm">
                @foreach (['Catat transaksi & anggaran tanpa batas', 'Scan struk & kategori otomatis', "Asisten AI hingga {$quota} aksi per hari", 'Pasang sebagai aplikasi di HP (PWA)'] as $item)
                    <li class="flex items-center gap-sm text-body-md text-on-surface">
                        <x-icon name="check_circle" class="text-[20px] text-income" /><span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="flex flex-col gap-sm">
                <a href="{{ $ctaUrl }}" class="btn-primary w-full text-label-lg">{{ auth()->check() ? 'Buka aplikasi' : "Coba gratis {$trialDays} hari" }}</a>
                <p class="text-label-sm text-muted text-center">
                    "Seumur hidup" berarti selama layanan beroperasi. Lihat <a href="{{ route('legal.terms') }}" class="text-primary hover:underline">Syarat Layanan</a>
                    dan <a href="{{ route('legal.refund') }}" class="text-primary hover:underline">Kebijakan Refund</a>.
                </p>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="max-w-5xl mx-auto px-lg py-section border-t border-border scroll-mt-20">
        <h2 class="text-headline-lg-mobile lg:text-headline-lg text-on-background mb-2xl">Pertanyaan yang sering ditanyakan</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-lg">
            @foreach ($faqs as $faq)
                <details class="card p-xl group">
                    <summary class="text-title-md text-on-surface cursor-pointer list-none flex items-center justify-between gap-md min-h-[44px]">
                        {{ $faq['q'] }}
                        <x-icon name="expand_more" class="text-[20px] text-muted transition group-open:rotate-180" />
                    </summary>
                    <p class="text-body-md text-muted mt-sm">{{ $faq['a'] }}</p>
                </details>
            @endforeach
        </div>
    </section>
</x-public-layout>
