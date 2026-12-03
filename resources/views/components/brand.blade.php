@props(['size' => 'md'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-sm']) }}>
    <img src="/icons/icon-192.png" alt="" width="40" height="40"
         class="{{ $size === 'lg' ? 'w-10 h-10' : 'w-9 h-9' }} rounded-md shadow-sm shrink-0">
    <span class="{{ $size === 'lg' ? 'text-headline-md' : 'text-title-lg' }} font-bold text-on-surface">KasKu <span class="text-primary">AI</span></span>
</span>
