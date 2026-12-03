@props(['href', 'icon', 'label', 'sub' => null, 'badge' => null, 'disabled' => false])
@php($tag = $disabled ? 'div' : 'a')
<{{ $tag }} @unless($disabled) href="{{ $href }}" @endunless
    class="min-h-[56px] px-xl py-md flex items-center justify-between gap-md {{ $disabled ? '' : 'hover:bg-surface-subtle' }}">
    <div class="flex items-center gap-md min-w-0">
        <x-icon :name="$icon" class="text-[20px] {{ $disabled && $badge ? 'text-muted' : 'text-primary' }}" />
        <div class="min-w-0">
            <span class="text-title-md block truncate {{ $disabled && $badge ? 'text-muted' : 'text-on-surface' }}">{{ $label }}</span>
            @if ($sub)<span class="text-label-sm text-muted">{{ $sub }}</span>@endif
        </div>
    </div>
    @if ($badge)
        <span class="badge bg-surface-subtle border border-border text-on-surface-subtle shrink-0">{{ $badge }}</span>
    @elseif (! $disabled)
        <x-icon name="chevron_right" class="text-[20px] text-muted" />
    @endif
</{{ $tag }}>
