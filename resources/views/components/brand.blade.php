@props(['size' => 'md'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-sm']) }}>
    <span class="{{ $size === 'lg' ? 'w-10 h-10' : 'w-9 h-9' }} rounded-md bg-primary text-on-primary inline-flex items-center justify-center">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">account_balance_wallet</span>
    </span>
    <span class="{{ $size === 'lg' ? 'text-headline-md' : 'text-title-lg' }} font-bold text-on-surface">KasKu AI</span>
</span>
