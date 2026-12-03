<x-app-layout title="Pengaturan">
    <section class="card flex flex-col gap-md" x-data="{ theme: localStorage.getItem('kasku.theme') || 'system' }">
        <div class="flex items-center gap-sm">
            <x-icon name="dark_mode" class="text-[22px] text-primary" />
            <h2 class="text-title-md text-on-surface">Tampilan</h2>
        </div>
        <p class="text-body-md text-muted">Disimpan di perangkat ini saja.</p>
        <div class="grid grid-cols-3 gap-sm" role="radiogroup" aria-label="Tema">
            @foreach (['system' => ['brightness_auto', 'Ikuti sistem'], 'light' => ['light_mode', 'Terang'], 'dark' => ['dark_mode', 'Gelap']] as $value => [$icon, $label])
                <button type="button" role="radio" :aria-checked="theme === '{{ $value }}'"
                        @click="theme = '{{ $value }}'; window.kaskuSetTheme(theme)"
                        class="min-h-[64px] rounded-md border flex flex-col items-center justify-center gap-xs text-label-md transition"
                        :class="theme === '{{ $value }}' ? 'border-primary bg-primary-soft text-on-primary-soft' : 'border-border text-muted'">
                    <x-icon :name="$icon" class="text-[20px]" />{{ $label }}
                </button>
            @endforeach
        </div>
    </section>

    <section class="card flex flex-col gap-md">
        <div class="flex items-center gap-sm">
            <x-icon name="notifications_active" class="text-[22px] text-primary" />
            <h2 class="text-title-md text-on-surface">Pengingat harian</h2>
        </div>
        <p class="text-body-md text-muted">Notifikasi dikirim sekali sehari pada jam pilihanmu, hanya jika kamu belum mencatat transaksi apa pun hari itu. Isi notifikasi tidak memuat data keuanganmu.</p>

        @unless ($pushEnabled)
            <p class="text-label-md rounded-md bg-surface-subtle text-muted p-md">Notifikasi belum dikonfigurasi di server ini (kunci VAPID kosong). Admin perlu menjalankan <code>php artisan kasku:vapid</code> dan mengisi .env.</p>
        @endunless

        <form method="POST" action="{{ route('settings.reminder') }}" class="flex flex-col gap-md">
            @csrf
            @method('PATCH')
            <label class="flex items-center gap-sm min-h-[44px] cursor-pointer">
                <input type="checkbox" name="reminder_enabled" value="1" @checked(old('reminder_enabled', $user->reminder_enabled)) class="w-5 h-5 accent-[rgb(var(--c-primary))]">
                <span class="text-body-md text-on-surface">Aktifkan pengingat</span>
            </label>
            <div class="flex flex-col gap-xs max-w-[200px]">
                <label for="reminder_time" class="field-label">Jam pengingat (WIB)</label>
                <input id="reminder_time" type="time" name="reminder_time" required value="{{ old('reminder_time', $user->reminder_time ?? '20:00') }}" class="field">
                @error('reminder_time') <p class="text-label-sm text-expense">{{ $message }}</p> @enderror
            </div>
            <div><button class="btn-primary">Simpan</button></div>
        </form>

        @if ($pushEnabled)
            <div class="border-t border-border pt-md flex flex-col gap-sm"
                 x-data="kaskuPush({ key: @js($vapidKey), endpoint: @js(route('settings.push.subscribe')), devices: {{ $devices }} })">
                <p class="text-label-md text-muted"><span x-text="devices"></span> perangkat terdaftar menerima notifikasi.</p>
                <template x-if="!supported">
                    <p class="text-label-md text-muted">Browser ini tidak mendukung notifikasi push. Di iPhone, pasang KasKu ke layar utama (Bagikan → Tambahkan ke Layar Utama) lalu buka dari sana.</p>
                </template>
                <div class="flex flex-wrap gap-sm" x-show="supported">
                    <button type="button" class="btn-primary" x-show="!subscribed" :disabled="busy" @click="enable()">
                        <x-icon name="notifications" class="text-[18px]" />Aktifkan di perangkat ini
                    </button>
                    <button type="button" class="btn-secondary" x-show="subscribed" :disabled="busy" @click="disable()">Matikan di perangkat ini</button>
                </div>
                <p class="text-label-md text-on-surface" x-show="message" x-text="message"></p>
                <form method="POST" action="{{ route('settings.push.test') }}">
                    @csrf
                    <button class="btn-secondary min-h-[36px] text-label-md">Kirim notifikasi uji</button>
                </form>
            </div>
        @endif
    </section>
</x-app-layout>
