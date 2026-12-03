<x-app-layout title="Kelola kategori">
    <section class="card flex flex-col gap-md" x-data="{ icon: 'label' }">
        <h2 class="text-title-lg text-on-surface">Tambah kategori</h2>
        <form method="POST" action="{{ route('categories.store') }}" class="grid grid-cols-1 sm:grid-cols-[1fr_auto_auto_auto] gap-md items-start">
            @csrf
            <div class="flex flex-col gap-xs">
                <label for="name" class="field-label">Nama</label>
                <input id="name" name="name" value="{{ old('name') }}" maxlength="60" required class="field" placeholder="Contoh: Kopi">
                <x-input-error :messages="$errors->get('name')" />
            </div>
            <div class="flex flex-col gap-xs">
                <label for="type" class="field-label">Tipe</label>
                <select id="type" name="type" class="field">
                    <option value="expense" @selected(old('type') === 'expense')>Pengeluaran</option>
                    <option value="income" @selected(old('type') === 'income')>Pemasukan</option>
                </select>
            </div>
            <div class="flex flex-col gap-xs">
                <label for="icon" class="field-label">Ikon</label>
                <div class="flex items-center gap-xs">
                    <span class="w-[44px] h-[44px] rounded-md bg-primary-soft text-on-primary-soft inline-flex items-center justify-center">
                        <span class="material-symbols-outlined text-[20px]" x-text="icon" aria-hidden="true"></span>
                    </span>
                    <select id="icon" name="icon" class="field" x-model="icon">
                        @foreach ($icons as $icon)
                            <option value="{{ $icon }}">{{ $icon }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="btn-primary sm:mt-[26px]">Tambah</button>
        </form>
    </section>

    @foreach (['expense' => 'Pengeluaran', 'income' => 'Pemasukan'] as $type => $label)
        <section class="flex flex-col gap-sm">
            <h2 class="text-label-md text-muted px-xs">{{ $label }}</h2>
            <div class="card p-0 divide-y divide-border">
                @forelse ($categories[$type] ?? [] as $category)
                    <div class="p-lg flex items-center justify-between gap-md" x-data="{ editing: false }">
                        <div class="flex items-center gap-md min-w-0 flex-1">
                            <span class="w-10 h-10 rounded-md bg-surface-subtle inline-flex items-center justify-center shrink-0">
                                <x-icon :name="$category->icon ?? 'label'" class="text-[20px]" />
                            </span>
                            <div class="min-w-0" x-show="!editing">
                                <p class="text-title-md text-on-surface truncate">{{ $category->name }}</p>
                                <p class="text-label-sm text-muted">{{ $category->transactions_count }} transaksi</p>
                            </div>
                            <form x-show="editing" x-cloak method="POST" action="{{ route('categories.update', $category) }}" class="flex flex-1 gap-sm">
                                @csrf @method('PATCH')
                                <input name="name" value="{{ $category->name }}" maxlength="60" required class="field" aria-label="Nama kategori">
                                <select name="icon" class="field w-auto" aria-label="Ikon">
                                    @foreach ($icons as $icon)
                                        <option value="{{ $icon }}" @selected($category->icon === $icon)>{{ $icon }}</option>
                                    @endforeach
                                </select>
                                <button class="btn-primary">Simpan</button>
                            </form>
                        </div>
                        <div class="flex items-center gap-xs shrink-0">
                            <button type="button" class="btn-icon" @click="editing = !editing" :aria-label="editing ? 'Batal' : 'Edit {{ e($category->name) }}'">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true" x-text="editing ? 'close' : 'edit'"></span>
                            </button>
                            <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                  x-data @submit.prevent="if (confirm('Hapus kategori {{ e($category->name) }}? Transaksinya tetap ada tanpa kategori.')) $el.submit()">
                                @csrf @method('DELETE')
                                <button class="btn-icon hover:text-expense hover:bg-expense-soft" aria-label="Hapus {{ $category->name }}"><x-icon name="delete" class="text-[18px]" /></button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="p-lg text-body-md text-muted">Belum ada kategori.</p>
                @endforelse
            </div>
        </section>
    @endforeach
</x-app-layout>
