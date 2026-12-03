<x-app-layout title="Scan struk">
    <div class="max-w-lg w-full mx-auto flex flex-col gap-lg">
        @if (! $ocrEnabled)
            <section class="card flex flex-col items-center text-center gap-md p-3xl">
                <x-icon name="document_scanner" class="text-[36px] text-muted" />
                <h2 class="text-headline-md text-on-surface">Scan struk belum tersedia</h2>
                <p class="text-body-md text-muted">Layanan OCR belum diaktifkan di server ini. Kamu tetap bisa mencatat transaksi secara manual.</p>
                <a href="{{ route('transactions.create') }}" class="btn-primary">Catat manual</a>
            </section>
        @else
            <section class="card p-2xl flex flex-col gap-lg" x-data="{ preview: null, busy: false }">
                <div class="flex flex-col gap-xs">
                    <h2 class="text-headline-md text-on-surface">Foto struk belanja</h2>
                    <p class="text-body-md text-muted">Pastikan struk lurus, terang, dan total terlihat jelas. Hasilnya bisa kamu koreksi sebelum disimpan.</p>
                </div>

                <form method="POST" action="{{ route('scans.store') }}" enctype="multipart/form-data" class="flex flex-col gap-md" @submit="busy = true">
                    @csrf
                    <label for="receipt" class="flex flex-col items-center justify-center gap-sm min-h-[200px] rounded-lg border-2 border-dashed border-border bg-surface-subtle neu-inset cursor-pointer p-lg text-center">
                        <template x-if="!preview">
                            <span class="flex flex-col items-center gap-sm text-muted">
                                <x-icon name="photo_camera" class="text-[36px] text-primary" />
                                <span class="text-label-lg text-on-surface">Ambil foto atau pilih gambar</span>
                                <span class="text-label-sm">JPG, PNG, atau WEBP, maks 5 MB</span>
                            </span>
                        </template>
                        <img x-show="preview" x-cloak :src="preview" alt="Pratinjau struk" class="max-h-[320px] rounded-md object-contain">
                    </label>
                    <input id="receipt" name="receipt" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" required class="sr-only"
                           @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                    <x-input-error :messages="$errors->get('receipt')" />

                    <button type="submit" class="btn-primary w-full" :disabled="!preview || busy">
                        <span x-show="!busy">Baca struk</span><span x-show="busy" x-cloak>Mengunggah…</span>
                    </button>
                </form>

                <p class="text-label-sm text-muted">
                    @if ($aiEnabled)
                        Teks dibaca dengan OCR lalu dirapikan AI (memakai 1 kuota; sisa {{ $remaining }} hari ini).
                    @else
                        Teks dibaca dengan OCR lalu dirapikan otomatis tanpa AI.
                    @endif
                    Foto dihapus setelah transaksi disimpan.
                </p>
            </section>
        @endif
    </div>
</x-app-layout>
