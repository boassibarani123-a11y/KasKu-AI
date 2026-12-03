@if (session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="rounded-lg border border-income/30 bg-income-soft px-lg py-md text-label-md text-on-income-soft flex items-center justify-between gap-md" role="status">
        <span class="flex items-center gap-sm"><x-icon name="check_circle" class="text-[20px]" />{{ session('success') }}</span>
        <button type="button" class="btn-icon w-8 h-8" @click="show = false" aria-label="Tutup"><x-icon name="close" class="text-[18px]" /></button>
    </div>
@endif
@if (session('error'))
    <div class="rounded-lg border border-expense/30 bg-expense-soft px-lg py-md text-label-md text-on-expense-soft flex items-center gap-sm" role="alert">
        <x-icon name="error" class="text-[20px]" />{{ session('error') }}
    </div>
@endif
