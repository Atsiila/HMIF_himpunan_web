@props(['title', 'subtitle' => null, 'back' => null])

<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        @if ($back)
            <a href="{{ $back }}" class="small text-decoration-none d-inline-flex align-items-center gap-1 mb-1">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        @endif
        <h1 class="h4 mb-0">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-secondary small mb-0 mt-1">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
