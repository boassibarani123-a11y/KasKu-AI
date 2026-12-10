<x-app-layout title="Kelola akun">
    <div class="max-w-3xl w-full mx-auto flex flex-col gap-lg">
        <p class="text-body-md text-muted">
            Pendaftaran umum ditutup. Buatkan akun di sini lalu berikan email &amp; kata sandinya ke orang tersebut.
            Setiap akun punya data sendiri yang terpisah; admin hanya mengelola akun, tidak bisa melihat transaksi orang lain.
        </p>

        <section class="card flex flex-col gap-md" x-data="{ show: false }">
            <div class="flex items-center gap-sm">
                <x-icon name="person_add" class="text-[22px] text-primary" />
                <h2 class="text-title-md text-on-surface">Buat akun baru</h2>
            </div>
            <form method="POST" action="{{ route('admin.users.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-md">
                @csrf
                <div class="flex flex-col gap-xs">
                    <label for="name" class="field-label">Nama</label>
                    <input id="name" name="name" required maxlength="255" value="{{ old('name') }}" placeholder="Budi" class="field">
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="email" class="field-label">Email</label>
                    <input id="email" name="email" type="email" required maxlength="255" value="{{ old('email') }}" placeholder="budi@gmail.com" class="field">
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="password" class="field-label">Kata sandi awal (min. 8 karakter)</label>
                    <div class="flex gap-xs">
                        <input id="password" name="password" :type="show ? 'text' : 'password'" required minlength="8" autocomplete="new-password" class="field flex-1">
                        <button type="button" class="btn-icon border border-border" @click="show = !show" :aria-label="show ? 'Sembunyikan' : 'Tampilkan'">
                            <x-icon name="visibility" class="text-[20px]" />
                        </button>
                    </div>
                    @error('password') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-sm min-h-[44px] self-end cursor-pointer">
                    <input type="checkbox" name="is_admin" value="1" @checked(old('is_admin')) class="w-5 h-5 rounded">
                    <span class="text-body-md text-on-surface">Jadikan admin (bisa mengelola akun)</span>
                </label>
                <div class="sm:col-span-2"><button class="btn-primary">Buat akun</button></div>
            </form>
        </section>

        <section class="card-flat divide-y divide-border">
            @foreach ($users as $u)
                @php($self = $u->id === auth()->id())
                <article class="p-lg flex flex-col gap-sm" x-data="{ reset: false }">
                    <div class="flex items-start justify-between gap-md">
                        <div class="min-w-0">
                            <p class="text-title-md text-on-surface truncate">
                                {{ $u->name }}
                                @if ($self)<span class="text-label-sm text-muted font-normal">(kamu)</span>@endif
                            </p>
                            <p class="text-body-md text-muted truncate">{{ $u->email }}</p>
                            <p class="text-label-sm text-muted">Dibuat {{ $u->created_at?->translatedFormat('d M Y') }}@if ($u->google_id) · terhubung Google @endif</p>
                        </div>
                        <div class="flex flex-wrap gap-xs justify-end shrink-0">
                            @if ($u->is_admin)<span class="badge bg-primary-soft text-on-primary-soft">Admin</span>@endif
                            @if ($u->disabled_at)
                                <span class="badge bg-expense-soft text-on-expense-soft">Nonaktif</span>
                            @else
                                <span class="badge bg-income-soft text-on-income-soft">Aktif</span>
                            @endif
                        </div>
                    </div>

                    @unless ($self)
                        <div class="flex flex-wrap gap-sm">
                            <button type="button" class="btn-secondary min-h-[36px] text-label-md" @click="reset = !reset">
                                <x-icon name="key" class="text-[18px]" />Reset kata sandi
                            </button>
                            <form method="POST" action="{{ route('admin.users.toggle', $u) }}">
                                @csrf @method('PATCH')
                                <button class="btn-secondary min-h-[36px] text-label-md">{{ $u->disabled_at ? 'Aktifkan' : 'Nonaktifkan' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" x-data
                                  @submit.prevent="if (confirm('Hapus akun {{ e($u->email) }} beserta SEMUA datanya? Tidak bisa dibatalkan.')) $el.submit()">
                                @csrf @method('DELETE')
                                <button class="min-h-[36px] px-md text-label-md text-expense hover:underline">Hapus</button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('admin.users.password', $u) }}" x-show="reset" x-cloak class="flex flex-col sm:flex-row gap-sm sm:items-end">
                            @csrf @method('PATCH')
                            <div class="flex flex-col gap-xs flex-1">
                                <label class="field-label" for="pw-{{ $u->id }}">Kata sandi baru</label>
                                <input id="pw-{{ $u->id }}" name="password" type="text" required minlength="8" autocomplete="off" class="field">
                            </div>
                            <button class="btn-primary">Simpan</button>
                        </form>
                    @else
                        <p class="text-label-sm text-muted">Ganti kata sandimu sendiri di <a href="{{ route('profile.edit') }}" class="text-primary hover:underline">Profil & keamanan</a>.</p>
                    @endunless
                </article>
            @endforeach
        </section>
        @error('password') <p class="field-error">{{ $message }}</p> @enderror
    </div>
</x-app-layout>
