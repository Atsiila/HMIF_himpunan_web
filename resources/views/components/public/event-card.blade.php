@props(['event'])

@php
    $tone = match ($event->status) {
        'upcoming' => 'text-bg-primary',
        'ongoing' => 'text-bg-success',
        'finished' => 'text-bg-secondary',
        default => 'text-bg-warning',
    };
@endphp

<article class="hmif-card h-100 d-flex flex-column overflow-hidden gs_reveal" data-tilt>
    <div class="d-flex">
        <div class="text-center text-white px-3 py-2 flex-shrink-0" style="background:linear-gradient(160deg,var(--hmif-navy),#16307c);min-width:82px">
            <div class="display-font fw-bold fs-4 lh-1">{{ $event->start_at->format('d') }}</div>
            <div class="text-uppercase" style="font-size:.7rem;letter-spacing:.12em">{{ $event->start_at->translatedFormat('M Y') }}</div>
        </div>
        <div class="p-3 flex-grow-1">
            <span class="badge {{ $tone }} mb-2">{{ $event->status_label }}</span>
            <h3 class="h6 display-font mb-1">
                <a href="{{ route('public.events.show', $event->slug) }}" class="text-decoration-none text-dark">{{ $event->title }}</a>
            </h3>
            <div class="small text-secondary">
                <i class="bi bi-geo-alt"></i> {{ $event->location ?: 'Lokasi menyusul' }}
            </div>
        </div>
    </div>
    <div class="px-3 pb-3 mt-auto">
        <p class="small text-secondary mb-2">{{ Str::limit(strip_tags((string) $event->description), 90) }}</p>
        <div class="d-flex align-items-center justify-content-between small">
            <span class="text-secondary"><i class="bi bi-clock"></i> {{ $event->start_at->format('H:i') }}</span>
            @if ($event->registration_open && in_array($event->status, ['upcoming', 'ongoing'], true))
                <a href="{{ route('public.events.show', $event->slug) }}#daftar" class="fw-semibold text-primary text-decoration-none hmif-arrow-link">Daftar <i class="bi bi-arrow-right"></i></a>
            @endif
        </div>
    </div>
</article>
