@props(['status'])
@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-md bg-income-soft px-md py-sm text-label-md text-on-income-soft']) }} role="status">{{ $status }}</div>
@endif
