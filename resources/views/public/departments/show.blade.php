@extends('layouts.public')

@section('title', $department->name . ' — ' . ($site['site_short_name'] ?? 'HMIF'))

@section('content')
    <x-public.page-hero :eyebrow="'Divisi ' . $department->code" :title="e($department->name)"
        :text="Str::limit((string) $department->description, 160)"
        :crumbs="['Beranda' => route('public.home'), 'Divisi' => route('public.departments'), $department->name => '#']" />

    <section class="section">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-8">
                    @if ($department->divisions->isNotEmpty())
                        <x-public.section-head eyebrow="Unit Kerja" title="Sub-divisi di bawah {{ $department->name }}" />
                        <div class="row g-4 gs_stagger mb-5" data-stagger="0.1">
                            @foreach ($department->divisions as $division)
                                <div class="col-md-6">
                                    <div class="hmif-card p-4 h-100">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <i class="bi bi-collection text-primary"></i>
                                            <h3 class="h6 display-font mb-0">{{ $division->name }}</h3>
                                        </div>
                                        <p class="small text-secondary">{{ $division->description }}</p>
                                        <div class="small text-secondary border-top pt-2">
                                            Penanggung jawab: <span class="fw-semibold text-dark">{{ $division->head?->full_name ?? 'belum terisi' }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <x-public.section-head eyebrow="Personel" title="Jabatan &amp; pemegangnya" />
                    <div class="hmif-card overflow-hidden gs_reveal">
                        <div class="table-responsive">
                            <table class="table mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Jabatan</th>
                                        <th>Unit</th>
                                        <th>Pemegang</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($positions as $position)
                                        <tr>
                                            <td class="fw-semibold">{{ $position->name }}</td>
                                            <td class="small text-secondary">{{ $position->division?->name ?? $position->department?->name ?? '—' }}</td>
                                            <td>
                                                @php
                                                    $holders = $position->assignments
                                                        ->filter(fn ($a) => $a->member !== null && ($a->ended_at === null || $a->ended_at->gte(now()->toDateString())))
                                                        ->pluck('member')
                                                        ->unique('id');
                                                @endphp
                                                @if ($holders->isNotEmpty())
                                                    <div class="d-flex flex-column gap-2">
                                                        @foreach ($holders as $holder)
                                                            <span class="d-inline-flex align-items-center gap-2">
                                                                <img src="{{ $holder->photo_url }}" alt="" width="32" height="32" class="rounded-circle" style="object-fit:cover" loading="lazy">
                                                                <span>{{ $holder->full_name }}</span>
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="small text-secondary">Belum terisi</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-center text-secondary py-4">Belum ada jabatan dipublikasikan.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="hmif-card p-4 mb-4 gs_reveal">
                        <h3 class="h6 display-font mb-3">Program kerja divisi</h3>
                        @forelse ($programs as $program)
                            <a href="{{ route('public.programs.show', $program->slug) }}" class="d-block text-decoration-none text-dark py-2 border-bottom">
                                <span class="fw-semibold small">{{ $program->name }}</span>
                                <div><x-status-badge :status="$program->status" /></div>
                            </a>
                        @empty
                            <p class="small text-secondary mb-0">Belum ada program kerja yang dipublikasikan.</p>
                        @endforelse
                    </div>

                    <div class="hmif-card p-4 mb-4 gs_reveal">
                        <h3 class="h6 display-font mb-3">Kegiatan terbaru</h3>
                        @forelse ($events as $event)
                            <a href="{{ route('public.events.show', $event->slug) }}" class="d-block text-decoration-none text-dark py-2 border-bottom">
                                <span class="fw-semibold small">{{ $event->title }}</span>
                                <div class="small text-secondary">{{ $event->start_at->translatedFormat('d F Y') }}</div>
                            </a>
                        @empty
                            <p class="small text-secondary mb-0">Belum ada kegiatan.</p>
                        @endforelse
                    </div>

                    @if ($achievements->isNotEmpty())
                        <div class="hmif-card p-4 gs_reveal">
                            <h3 class="h6 display-font mb-3">Prestasi terkait</h3>
                            <ul class="list-unstyled small text-secondary mb-0">
                                @foreach ($achievements as $achievement)
                                    <li class="mb-2"><i class="bi bi-trophy text-warning"></i> {{ $achievement->title }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
