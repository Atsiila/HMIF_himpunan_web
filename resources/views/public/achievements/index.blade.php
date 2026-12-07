@extends('layouts.public')

@section('title', 'Prestasi — ' . ($site['site_short_name'] ?? 'HMIF'))

@section('content')
    <x-public.page-hero eyebrow="Capaian" title="Prestasi Anggota"
        text="Apresiasi untuk setiap kemenangan yang diraih mahasiswa Teknik Informatika di kompetisi dan kepanitiaan."
        :crumbs="['Beranda' => route('public.home'), 'Prestasi' => '#']" />

    <section class="section">
        <div class="container">
            <form method="GET" class="hmif-card p-3 p-lg-4 mb-4 gs_reveal" role="search">
                <div class="row g-3 align-items-center">
                    <div class="col-md-6">
                        <label class="visually-hidden" for="q">Cari prestasi</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama prestasi atau penyelenggara…">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="visually-hidden" for="level">Tingkat</label>
                        <select name="level" id="level" class="form-select" data-auto-submit>
                            <option value="">Semua tingkat</option>
                            @foreach ($levels as $key => $label)
                                <option value="{{ $key }}" @selected(request('level') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button class="btn btn-primary rounded-pill">Cari</button>
                    </div>
                </div>
            </form>

            <div class="row g-4 mb-5">
                @forelse ($achievements as $achievement)
                    <div class="col-md-6 col-lg-4">
                        <article class="hmif-card h-100 overflow-hidden d-flex flex-column gs_reveal">
                            <div class="img-zoom-wrap ratio ratio-16x9">
                                <img src="{{ $achievement->image_url }}" alt="{{ $achievement->title }}" class="object-fit-cover" loading="lazy">
                            </div>
                            <div class="p-3 p-lg-4 d-flex flex-column flex-grow-1">
                                <div class="d-flex flex-wrap gap-2 small mb-2">
                                    <span class="badge rounded-pill text-bg-primary">{{ $levels[$achievement->level] ?? ucfirst($achievement->level) }}</span>
                                    @if ($achievement->category)
                                        <span class="badge rounded-pill text-bg-light border">{{ $categories[$achievement->category] ?? $achievement->category }}</span>
                                    @endif
                                    <span class="ms-auto text-secondary">{{ $achievement->achieved_at->translatedFormat('M Y') }}</span>
                                </div>
                                <h2 class="h6 display-font mb-1">{{ Str::limit($achievement->title, 70) }}</h2>
                                @if ($achievement->member)
                                    <p class="small mb-2">
                                        <img src="{{ $achievement->member->photo_url }}" alt="" width="22" height="22" class="rounded-circle me-1" style="object-fit:cover" loading="lazy">
                                        {{ $achievement->member->name }}
                                        @if ($achievement->department)
                                            <span class="text-secondary">· {{ $achievement->department->name }}</span>
                                        @endif
                                    </p>
                                @endif
                                <p class="small text-secondary mb-0">{{ Str::limit($achievement->description ?? '', 90) }}</p>
                                @if ($achievement->organizer)
                                    <div class="small text-secondary mt-2"><i class="bi bi-award"></i> {{ $achievement->organizer }}</div>
                                @endif
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="hmif-card p-5 text-center text-secondary">
                            <i class="bi bi-trophy fs-2 d-block mb-2"></i>
                            Belum ada prestasi yang dipublikasikan pada filter ini.
                        </div>
                    </div>
                @endforelse
            </div>

            <div class="mt-5">{{ $achievements->links() }}</div>

            @if ($grouped->isNotEmpty())
                <div class="mt-5 pt-4 border-top">
                    <x-public.section-head eyebrow="Rekapitulasi" title="Riwayat prestasi per tahun" center />
                    <div class="hmif-timeline mx-auto" style="max-width:820px">
                        @foreach ($grouped as $year => $items)
                            <div class="tl-item gs_reveal">
                                <div class="d-flex align-items-baseline gap-2 mb-2">
                                    <span class="display-font fw-bold fs-4 text-primary">{{ $year }}</span>
                                    <span class="small text-secondary">{{ $items->count() }} prestasi</span>
                                </div>
                                <ul class="list-unstyled small mb-0 text-body">
                                    @foreach ($items->take(6) as $item)
                                        <li class="mb-1">
                                            <i class="bi bi-trophy-fill text-warning me-1"></i>{{ $item->title }}
                                            <span class="text-secondary">— {{ $item->member?->name ?: 'Kelompok' }}</span>
                                        </li>
                                    @endforeach
                                    @if ($items->count() > 6)
                                        <li class="text-secondary fst-italic">+{{ $items->count() - 6 }} prestasi lainnya pada {{ $year }}</li>
                                    @endif
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
