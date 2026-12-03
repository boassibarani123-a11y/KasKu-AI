@props(['title' => null])
<section class="flex flex-col gap-sm">
    @if ($title)<h2 class="text-label-md text-muted px-xs">{{ $title }}</h2>@endif
    <div class="card p-0 divide-y divide-border">{{ $slot }}</div>
</section>
