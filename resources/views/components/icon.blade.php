@props(['name', 'fill' => false])
<span {{ $attributes->merge(['class' => 'material-symbols-outlined'.($fill ? ' icon-fill' : '')]) }} aria-hidden="true">{{ $name }}</span>
