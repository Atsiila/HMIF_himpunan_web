@props(['program'])

@php
    $tone = match ($program->status) {
        'running' => 'bg-success',
        'finished' => 'bg-primary',
        'postponed' => 'bg-warning',
        'canceled' => 'bg-danger',
        default => 'bg-info',
    };
@endphp

<article class="hmif-card h-100 d-flex flex-column p-3 p-lg-4 gs_reveal" data-tilt>
    <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="badge {{ $tone }}">{{ $program->status_label }}</span>
        <span class="small text-secondary">{{ $program->code }}</span>
    </div>
    <h3 class="h6 display-font mb-1">
        <a class="text-decoration-none text-dark" href="{{ route('public.programs.show', $program->slug) }}">{{ $program->name }}</a>
    </h3>
    <div class="small text-secondary mb-2">
        @if ($program->department)<i class="bi bi-diagram-3"></i> {{ $program->department->name }}@endif
    </div>
    <p class="small text-secondary flex-grow-1">{{ Str::limit(strip_tags((string) $program->description), 100) }}</p>
    <div class="mt-2">
        <div class="d-flex justify-content-between small mb-1">
            <span class="fw-semibold">Progres</span>
            <span class="text-secondary">{{ $program->progress }}%</span>
        </div>
        <div class="progress" style="height:6px;background:rgba(148,163,184,.2)" role="progressbar" aria-label="Progres program" aria-valuenow="{{ $program->progress }}" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar" data-progress-target="{{ $program->progress }}%" style="width:{{ $program->progress }}%;background:linear-gradient(90deg,var(--hmif-electric),var(--hmif-electric-2))"></div>
        </div>
    </div>
</article>
