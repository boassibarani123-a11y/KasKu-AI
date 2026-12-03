{{-- Satu baris transaksi; dipakai di daftar transaksi & beranda. --}}
@props(['tx', 'actions' => true, 'showDate' => false])
@php($income = $tx->type === 'income')
<div class="p-lg flex items-center justify-between gap-md">
    <div class="flex items-center gap-md min-w-0">
        <span class="w-10 h-10 rounded-md inline-flex items-center justify-center shrink-0 {{ $income ? 'bg-income-soft text-on-income-soft' : 'bg-surface-subtle text-on-surface' }}">
            <x-icon :name="$tx->category?->icon ?? ($income ? 'payments' : 'receipt')" class="text-[20px]" />
        </span>
        <div class="min-w-0">
            <p class="text-title-md text-on-surface truncate">{{ $tx->note ?: ($tx->category?->name ?? ($income ? 'Pemasukan' : 'Pengeluaran')) }}</p>
            <p class="text-label-sm text-muted truncate">
                @if (in_array($tx->categorized_by, ['ai', 'rule', 'fallback'], true))
                    <span class="material-symbols-outlined text-[14px] align-[-2px] text-ai-accent" title="Kategori dipilih otomatis{{ $tx->categorized_by === 'ai' ? ' oleh AI' : '' }}" aria-label="Kategori otomatis">auto_awesome</span>
                @endif
                {{ $tx->category?->name ?? 'Tanpa kategori' }} · {{ $tx->wallet }}
                @if ($showDate) · {{ $tx->transaction_date->translatedFormat('j M') }} @endif
                @if ($tx->source !== 'manual') · <span class="uppercase">{{ $tx->source }}</span> @endif
            </p>
        </div>
    </div>
    <div class="flex items-center gap-xs shrink-0">
        <span class="text-title-md amount {{ $income ? 'text-on-income-soft' : 'text-expense' }}">{{ rupiah($tx->amount, true, $tx->type) }}</span>
        @if ($actions)
            <a href="{{ route('transactions.edit', $tx) }}" class="btn-icon" aria-label="Edit {{ $tx->note }}">
                <x-icon name="edit" class="text-[18px]" />
            </a>
            <form method="POST" action="{{ route('transactions.destroy', $tx) }}"
                  x-data @submit.prevent="if (confirm('Hapus transaksi ini? Tindakan ini tidak bisa dibatalkan.')) $el.submit()">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-icon hover:text-expense hover:bg-expense-soft" aria-label="Hapus {{ $tx->note }}">
                    <x-icon name="delete" class="text-[18px]" />
                </button>
            </form>
        @endif
    </div>
</div>
