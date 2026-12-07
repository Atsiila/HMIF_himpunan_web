@props(['department'])

@php
    $positions = $department->positions_count ?? null;
    $divisions = $department->divisions_count ?? ($department->relationLoaded('divisions') ? $department->divisions->count() : null);
@endphp

<article class="hmif-card h-100 p-4 d-flex flex-column gs_reveal" data-tilt>
    <div class="d-flex align-items-center gap-3 mb-3">
        <span class="hmif-card-icon flex-shrink-0 fs-5">
            <i class="bi bi-diagram-2-fill"></i>
        </span>
        <div>
            <h3 class="h6 display-font mb-0">{{ $department->name }}</h3>
            <span class="small text-secondary">{{ $department->code }}</span>
        </div>
    </div>
    <p class="small text-secondary flex-grow-1">{{ Str::limit((string) $department->description, 120) }}</p>
    <div class="d-flex align-items-center justify-content-between pt-2 border-top">
        <span class="small text-secondary">
            @if ($positions !== null)
                {{ $positions }} jabatan
            @endif
            @if ($divisions !== null && $divisions > 0)
                &middot; {{ $divisions }} sub-divisi
            @endif
        </span>
        <a href="{{ route('public.departments.show', $department->slug) }}" class="small fw-semibold text-primary text-decoration-none hmif-arrow-link">
            Lihat detail <i class="bi bi-arrow-right"></i>
        </a>
    </div>
</article>
