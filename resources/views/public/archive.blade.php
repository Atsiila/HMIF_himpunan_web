@extends('layouts.public')

@section('title', 'Arsip Kepengurusan — ' . ($site['site_short_name'] ?? 'HMIF'))

@section('content')
    <x-public.page-hero eyebrow="Dokumentasi Internal" title="Arsip Kepengurusan"
        text="Susunan pengurus periode sebelumnya disimpan permanen dan tidak pernah ditimpa oleh periode baru."
        :crumbs="['Beranda' => route('public.home'), 'Arsip' => '#']" />

    <section class="section">
        <div class="container">
            @forelse ($periods as $entry)
                @php $chart = $entry['chart']; @endphp
                <div class="hmif-card mb-4 gs_reveal">
                    <button class="w-100 d-flex align-items-center justify-content-between gap-3 p-4 bg-white border-0 text-start"
                            data-bs-toggle="collapse" href="#periode-{{ $entry['period']->id }}" role="button" aria-expanded="false">
                        <span>
                            <span class="display-font fw-bold d-block">{{ $entry['period']->name }}</span>
                            <span class="small text-secondary">
                                {{ $entry['period']->year_start }}–{{ $entry['period']->year_end }}
                                &middot; {{ $chart['core']->count() }} formasi inti
                                &middot; {{ $chart['departments']->count() }} divisi
                                &middot; <x-status-badge :status="$entry['period']->status" />
                            </span>
                        </span>
                        <i class="bi bi-chevron-down"></i>
                    </button>

                    <div class="collapse" id="periode-{{ $entry['period']->id }}">
                        <div class="p-4 pt-0">
                            @if ($entry['period']->description)
                                <p class="text-secondary small">{{ $entry['period']->description }}</p>
                            @endif

                            <h3 class="h6 display-font mt-4 mb-3">Formasi Inti</h3>
                            <div class="org-chart">
                                <div class="org-row">
                                    @forelse ($chart['core'] as $node)
                                        <x-public.org-node :node="$node" :show-photo="false" />
                                    @empty
                                        <p class="text-secondary small mb-0">Formasi inti tidak tercatat.</p>
                                    @endforelse
                                </div>
                            </div>

                            <h3 class="h6 display-font mt-4 mb-3">Divisi</h3>
                            <div class="row g-3">
                                @forelse ($chart['departments'] as $group)
                                    <div class="col-md-6 col-xl-4">
                                        <div class="border rounded-3 p-3 h-100">
                                            <div class="fw-semibold">{{ $group['department']->name }}</div>
                                            <div class="small text-secondary mb-2">
                                                Kepala: {{ $group['head']['holder']?->full_name ?? '—' }}
                                            </div>
                                            @foreach ($group['divisions'] as $division)
                                                <div class="small border-top pt-2 mt-1">
                                                    <span class="fw-semibold">{{ $division['division']->name }}</span>
                                                    <span class="text-secondary">— {{ $division['head']['holder']?->full_name ?? '—' }},
                                                        {{ $division['staff']->whereNotNull('holder')->count() }} pengurus</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12"><p class="text-secondary small mb-0">Tidak ada divisi tercatat pada periode ini.</p></div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="hmif-card p-5 text-center text-secondary">
                    Arsip kepengurusan belum tersedia.
                </div>
            @endforelse

            <div class="text-center mt-4 gs_reveal">
                <a href="{{ route('public.structure') }}" class="btn btn-primary rounded-pill px-4">Lihat Periode Aktif</a>
            </div>
        </div>
    </section>
@endsection
