<x-app-layout title="Impor CSV">
    <div class="max-w-2xl w-full mx-auto flex flex-col gap-lg">
        <form method="POST" action="{{ route('imports.store') }}" enctype="multipart/form-data" class="card p-2xl flex flex-col gap-lg" x-data="{ name: '', busy: false }" @submit="busy = true">
            @csrf
            <div class="flex flex-col gap-xs">
                <h2 class="text-headline-md text-on-surface">Impor mutasi dari CSV</h2>
                <p class="text-body-md text-muted">Unduh mutasi dari internet banking atau aplikasi e-wallet dalam format CSV, lalu unggah di sini. Kamu bisa memeriksa dan memilih baris sebelum disimpan.</p>
            </div>

            <label for="file" class="flex items-center gap-md rounded-lg border-2 border-dashed border-border bg-surface-subtle neu-inset p-lg cursor-pointer">
                <span class="w-12 h-12 rounded-md bg-primary-soft text-on-primary-soft inline-flex items-center justify-center shrink-0"><x-icon name="upload_file" class="text-[24px]" /></span>
                <span class="flex flex-col min-w-0">
                    <span class="text-title-md text-on-surface truncate" x-text="name || 'Pilih file CSV'"></span>
                    <span class="text-label-sm text-muted">Maks 2 MB · {{ number_format(\App\Services\Import\CsvReader::MAX_ROWS, 0, ',', '.') }} baris · pemisah koma, titik koma, atau tab</span>
                </span>
            </label>
            <input id="file" name="file" type="file" accept=".csv,text/csv" required class="sr-only" @change="name = $event.target.files[0]?.name || ''">
            <x-input-error :messages="$errors->get('file')" />

            <button type="submit" class="btn-primary w-full" :disabled="!name || busy">
                <span x-show="!busy">Baca file</span><span x-show="busy" x-cloak>Membaca…</span>
            </button>

            <ul class="text-label-sm text-muted list-disc pl-lg flex flex-col gap-xs">
                <li>Kolom tanggal, keterangan, dan nominal ditebak otomatis; kamu bisa mengubahnya.</li>
                <li>Mendukung nominal "1.250.000", "1,250,000.00", tanda minus, atau penanda DB/CR, serta kolom debet/kredit terpisah.</li>
                <li>Transaksi yang sudah pernah tercatat ditandai duplikat dan tidak dipilih.</li>
            </ul>
        </form>

        <section class="card flex items-center justify-between gap-md">
            <div class="flex items-center gap-md">
                <x-icon name="account_balance" class="text-[24px] text-muted" />
                <div>
                    <h3 class="text-title-md text-muted">Hubungkan bank</h3>
                    <p class="text-label-sm text-muted">Sinkron otomatis lewat aggregator resmi. Kami tidak akan pernah meminta password atau PIN bank/e-wallet.</p>
                </div>
            </div>
            <span class="badge bg-surface-subtle border border-border text-on-surface-subtle shrink-0">Segera hadir</span>
        </section>
    </div>
</x-app-layout>
