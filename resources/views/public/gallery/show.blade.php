@extends('layouts.public')

@section('title', $album->title . ' — Galeri ' . ($site['site_short_name'] ?? 'HMIF'))

@section('content')
    <x-public.page-hero :eyebrow="$album->category ?: 'Galeri'" :title="e($album->title)" :text="$album->description"
        :crumbs="['Beranda' => route('public.home'), 'Galeri' => route('public.gallery'), $album->title => '#']" />

    <section class="section">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 gs_reveal">
                <div class="small text-secondary">
                    <i class="bi bi-image me-1"></i> {{ $album->photos->count() }} foto
                    @if ($album->event)
                        · dari kegiatan
                        <a href="{{ route('public.events.show', $album->event->slug) }}" class="text-primary text-decoration-none fw-semibold">{{ $album->event->title }}</a>
                    @endif
                </div>
                <a href="{{ route('public.gallery') }}" class="btn btn-sm btn-outline-primary rounded-pill" data-no-transition>
                    <i class="bi bi-arrow-left me-1"></i> Semua Album
                </a>
            </div>

            @if ($album->photos->isEmpty())
                <div class="hmif-card p-5 text-center text-secondary">Album ini belum berisi foto.</div>
            @else
                <div class="row g-3 gallery-grid">
                    @foreach ($album->photos as $photo)
                        <div class="col-6 col-md-4 col-lg-3 gs_reveal">
                            <button type="button" class="gallery-item" data-lightbox="{{ $photo->url }}" data-gallery-group="album-detail"
                                    aria-label="{{ $photo->caption ?: $album->title }}">
                                <img src="{{ $photo->url }}" alt="{{ $photo->caption ?: $album->title }}" loading="lazy">
                                <span class="gallery-overlay"><span class="small">{{ $photo->caption ?: 'Tanpa keterangan' }}</span></span>
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($others->isNotEmpty())
                <div class="mt-5">
                    <x-public.section-head eyebrow="Album Lainnya" title="Lanjutkan menjelajah" />
                    <div class="row g-4">
                        @foreach ($others as $other)
                            <div class="col-6 col-lg-3">
                                <a href="{{ route('public.gallery.show', $other->slug) }}" class="hmif-card d-block text-decoration-none overflow-hidden gs_reveal">
                                    <span class="img-zoom-wrap d-block ratio ratio-4x3">
                                        <img src="{{ $other->cover_url }}" alt="{{ $other->title }}" class="object-fit-cover" loading="lazy">
                                    </span>
                                    <span class="d-block p-3">
                                        <span class="d-block fw-semibold text-dark small">{{ Str::limit($other->title, 34) }}</span>
                                        <span class="small text-secondary"><i class="bi bi-image"></i> {{ $other->photos_count }} foto</span>
                                    </span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
