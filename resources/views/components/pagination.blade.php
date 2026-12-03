@props(['paginator', 'label' => 'data'])
@if ($paginator->total() > 0)
    <nav class="flex flex-wrap items-center justify-between gap-md pt-sm" aria-label="Navigasi halaman">
        <span class="text-label-sm text-muted amount">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $label }}
        </span>
        <div class="flex items-center gap-xs">
            @if ($paginator->onFirstPage())
                <span class="btn bg-surface-subtle border border-border text-on-surface-subtle cursor-not-allowed text-label-md" aria-disabled="true">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-secondary text-label-md">Sebelumnya</a>
            @endif
            <span class="px-sm text-label-md text-muted amount">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-secondary text-label-md">Berikutnya</a>
            @else
                <span class="btn bg-surface-subtle border border-border text-on-surface-subtle cursor-not-allowed text-label-md" aria-disabled="true">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif
