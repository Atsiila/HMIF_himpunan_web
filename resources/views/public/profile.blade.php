@extends('layouts.public')

@section('title', 'Profil Organisasi — ' . ($site['site_short_name'] ?? 'HMIF'))
@section('page_title', 'Profil')

@section('content')
    <x-public.page-hero eyebrow="Tentang Kami" :title="$site['site_name'] ?? 'Profil Organisasi'"
        :text="$site['site_tagline'] ?? ''"
        :crumbs="['Beranda' => route('public.home'), 'Profil' => '#']" />

    <section class="section">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-8">
                    <x-public.section-head eyebrow="Sejarah" title="Perjalanan organisasi" />
                    <div class="hmif-card p-4 p-lg-5 gs_reveal">
                        <p class="lead text-secondary">{{ $history ?: 'Sejarah organisasi belum diisi. Tulis lewat Pengaturan → Profil.' }}</p>
                        @if ($periods->count())
                            <div class="row g-3 mt-4">
                                <div class="col-sm-4">
                                    <div class="border rounded-3 p-3">
                                        <div class="display-font fw-bold fs-4">{{ $members }}</div>
                                        <div class="small text-secondary">Anggota tercatat</div>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="border rounded-3 p-3">
                                        <div class="display-font fw-bold fs-4">{{ $programs }}</div>
                                        <div class="small text-secondary">Program kerja publik</div>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="border rounded-3 p-3">
                                        <div class="display-font fw-bold fs-4">{{ $periods->count() }}</div>
                                        <div class="small text-secondary">Periode kepengurusan</div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="hmif-card p-4 gs_reveal">
                        <h3 class="h6 display-font mb-3"><i class="bi bi-compass text-primary"></i> Ringkasan Visi</h3>
                        <p class="text-secondary small mb-4">{{ $site['about_mission_statement'] ?? '' }}</p>
                        <div class="d-grid gap-2">
                            <a class="btn btn-outline-primary btn-sm rounded-pill" href="{{ route('public.structure') }}">Struktur Organisasi</a>
                            <a class="btn btn-outline-primary btn-sm rounded-pill" href="{{ route('public.departments') }}">Divisi</a>
                            <a class="btn btn-outline-primary btn-sm rounded-pill" href="{{ route('public.archive') }}">Arsip Kepengurusan</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section section-glass-band">
        <div class="container">
            <x-public.section-head eyebrow="Arah Organisasi" title="Visi, Misi, Tujuan &amp; Nilai" center />

            <div class="row g-4">
                <div class="col-lg-6 gs_reveal">
                    <div class="hmif-card p-4 p-lg-5 h-100">
                        <span class="section-eyebrow mb-2 d-inline-flex"><i class="bi bi-eye"></i> Visi</span>
                        @forelse ($visi as $item)
                            <h3 class="h5 display-font mt-2">{{ $item->title }}</h3>
                            <p class="text-secondary">{{ $item->content }}</p>
                        @empty
                            <p class="text-secondary mb-0">Visi belum dipublikasikan.</p>
                        @endforelse
                    </div>
                </div>
                <div class="col-lg-6 gs_reveal">
                    <div class="hmif-card p-4 p-lg-5 h-100">
                        <span class="section-eyebrow mb-2 d-inline-flex"><i class="bi bi-bullseye"></i> Misi</span>
                        <ol class="ps-3 mb-0">
                            @forelse ($misi as $item)
                                <li class="mb-3">
                                    <span class="fw-semibold">{{ $item->title }}</span>
                                    <div class="text-secondary small">{{ $item->content }}</div>
                                </li>
                            @empty
                                <li class="text-secondary">Misi belum dipublikasikan.</li>
                            @endforelse
                        </ol>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3 gs_reveal">
                    <div class="hmif-card p-4 h-100">
                        <span class="section-eyebrow mb-2 d-inline-flex"><i class="bi bi-flag"></i> Tujuan</span>
                        @forelse ($tujuan as $item)
                            <p class="small text-secondary mb-2"><span class="fw-semibold text-dark">{{ $item->title }}.</span> {{ $item->content }}</p>
                        @empty
                            <p class="small text-secondary mb-0">Belum ada tujuan yang dipublikasikan.</p>
                        @endforelse
                    </div>
                </div>

                <div class="col-md-6 col-lg-9">
                    <div class="row g-3 h-100 gs_stagger" data-stagger="0.08">
                        @foreach ($nilai as $item)
                            <div class="col-sm-6 col-xl-3">
                                <div class="hmif-card p-4 h-100 text-center">
                                    <i class="bi {{ $item->icon ?: 'bi-gem' }} fs-2 text-primary"></i>
                                    <h3 class="h6 display-font mt-2 mb-1">{{ $item->title }}</h3>
                                    <p class="small text-secondary mb-0">{{ $item->content }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-5">
                    <x-public.section-head eyebrow="Timeline" title="Milestone organisasi" />
                    <p class="text-secondary gs_reveal">Urutan peristiwa penting disusun dari basis data, sehingga pengurus cukup menambah
                        catatan baru tanpa menyentuh kode tampilan.</p>
                </div>
                <div class="col-lg-7">
                    <div class="hmif-timeline position-relative">
                        @forelse ($milestones as $year => $items)
                            @foreach ($items as $item)
                                <div class="tl-item gs_reveal">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge text-bg-primary">{{ $year }}</span>
                                        <h3 class="h6 display-font mb-0">{{ $item->title }}</h3>
                                    </div>
                                    <p class="small text-secondary mb-0">{{ $item->description }}</p>
                                </div>
                            @endforeach
                        @empty
                            <div class="hmif-card p-4 text-secondary">Belum ada milestone yang dipublikasikan.</div>
                        @endforelse
                        <div class="position-absolute top-0 start-0 h-100 gs_timeline_line" style="width:2px;background:var(--hmif-electric);transform-origin:top;transform:scaleY(0)"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
