@extends('layouts.public')

@section('title', $program->name . ' — Program Kerja')

@section('content')
    <x-public.page-hero :eyebrow="'Program Kerja ' . $program->code" :title="e($program->name)"
        :text="Str::limit(strip_tags((string) $program->description), 160)"
        :crumbs="['Beranda' => route('public.home'), 'Program Kerja' => route('public.programs'), Str::limit($program->name, 28) => '#']" />

    <section class="section">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-8">
                    <div class="hmif-card p-4 p-lg-5 gs_reveal">
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <x-status-badge :status="$program->status" />
                            @if ($program->department)
                                <a href="{{ route('public.departments.show', $program->department->slug) }}" class="badge text-bg-light text-decoration-none">{{ $program->department->name }}</a>
                            @endif
                            @if ($program->period)
                                <span class="badge text-bg-light">{{ $program->period->name }}</span>
                            @endif
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-6 col-md-3">
                                <div class="small text-secondary">Mulai</div>
                                <div class="fw-semibold">{{ $program->start_date?->translatedFormat('d M Y') ?? '—' }}</div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="small text-secondary">Target selesai</div>
                                <div class="fw-semibold">{{ $program->end_date?->translatedFormat('d M Y') ?? '—' }}</div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="small text-secondary">Penanggung jawab</div>
                                <div class="fw-semibold">{{ $program->pic?->full_name ?? '—' }}</div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="small text-secondary">Progres</div>
                                <div class="fw-semibold">{{ $program->progress }}%</div>
                            </div>
                        </div>

                        <div class="progress mb-4" style="height:8px" role="progressbar" aria-label="Progres program" aria-valuenow="{{ $program->progress }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width:{{ $program->progress }}%;background:linear-gradient(90deg,var(--hmif-electric),var(--hmif-electric-2))"></div>
                        </div>

                        <h2 class="h5 display-font">Deskripsi</h2>
                        <p class="text-secondary">{!! nl2br(e($program->description)) !!}</p>

                        @if ($program->targets)
                            <h2 class="h5 display-font mt-4">Target &amp; Indikator</h2>
                            <p class="text-secondary">{!! nl2br(e($program->targets)) !!}</p>
                        @endif
                    </div>

                    @if ($program->events->isNotEmpty())
                        <x-public.section-head eyebrow="Pelaksanaan" title="Kegiatan terkait" class="mt-5" />
                        <div class="row g-4 gs_stagger" data-stagger="0.1">
                            @foreach ($program->events as $event)
                                <div class="col-md-6"><x-public.event-card :event="$event" /></div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="col-lg-4">
                    @if ($program->image)
                        <div class="hmif-card overflow-hidden mb-4 gs_img_reveal">
                            <img src="{{ asset('storage/' . $program->image) }}" alt="{{ $program->name }}" class="w-100" loading="lazy">
                        </div>
                    @endif

                    <div class="hmif-card p-4 gs_reveal">
                        <h3 class="h6 display-font mb-3">Program lain</h3>
                        @forelse ($related as $item)
                            <a href="{{ route('public.programs.show', $item->slug) }}" class="d-block text-decoration-none text-dark py-2 border-bottom">
                                <span class="fw-semibold small">{{ $item->name }}</span>
                                <div><x-status-badge :status="$item->status" /></div>
                            </a>
                        @empty
                            <p class="small text-secondary mb-0">Belum ada program terkait.</p>
                        @endforelse
                        <a href="{{ route('public.programs') }}" class="btn btn-outline-primary btn-sm rounded-pill mt-3">Semua program kerja</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
