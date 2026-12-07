@extends('layouts.public')

@section('title', 'Galeri — ' . ($site['site_short_name'] ?? 'HMIF'))

@section('content')
    <x-public.page-hero eyebrow="Dokumentasi" title="Galeri Kegiatan"
        text="Momen-momen yang kami abadikan sepanjang periode kepengurusan. Klik foto untuk melihat ukuran penuh."
        :crumbs="['Beranda' => route('public.home'), 'Galeri' => '#']" />

    <section class="section">
        <div class="container">
            <div class="d-flex flex-wrap gap-2 justify-content-center mb-5 gs_reveal">
                <a href="{{ route('public.gallery') }}"
                   class="btn btn-sm rounded-pill {{ $active === 'all' ? 'btn-primary' : 'btn-outline-primary' }}">Semua</a>
                @foreach ($categories->filter() as $category)
                    <a href="{{ route('public.gallery', ['kategori' => $category]) }}"
                       class="btn btn-sm rounded-pill {{ $active === $category ? 'btn-primary' : 'btn-outline-primary' }}">{{ Str::ucfirst($category) }}</a>
                @endforeach
            </div>

            <div class="row g-4">
                @forelse ($albums as $album)
                    <div class="col-md-6 gs_reveal">
                        <div class="hmif-card h-100 overflow-hidden">
                            <div class="row g-0">
                                <div class="col-12 col-sm-5">
                                    <a href="{{ route('public.gallery.show', $album->slug) }}" class="img-zoom-wrap d-block ratio ratio-16x9 ratio-sm-4x3 h-100" tabindex="-1" aria-hidden="true">
                                        <img src="{{ $album->cover_url }}" alt="{{ $album->title }}" class="object-fit-cover" loading="lazy">
                                    </a>
                                </div>
                                <div class="col-12 col-sm-7 p-3">
                                    <div class="small text-secondary mb-1">
                                        <span class="badge text-bg-light border">{{ $album->category ?: 'Umum' }}</span>
                                        <span class="ms-1"><i class="bi bi-image"></i> {{ $album->photos_count }} foto</span>
                                    </div>
                                    <h2 class="h6 display-font mb-1">
                                        <a href="{{ route('public.gallery.show', $album->slug) }}" class="text-decoration-none text-dark">{{ $album->title }}</a>
                                    </h2>
                                    <p class="small text-secondary mb-2">{{ Str::limit($album->description ?? '', 70) }}</p>
                                    @if ($album->event)
                                        <a href="{{ route('public.events.show', $album->event->slug) }}" class="small text-primary text-decoration-none">
                                            <i class="bi bi-calendar-event"></i> {{ Str::limit($album->event->title, 30) }}
                                        </a>
                                    @endif
                                </div>
                            </div>

                            @if ($album->photos->count() > 1)
                                <div class="row g-1 p-2 gallery-grid">
                                    @foreach ($album->photos->skip(1) as $photo)
                                        <div class="col-3">
                                            <button type="button" class="gallery-item" data-lightbox="{{ $photo->url }}" data-gallery-group="album"
                                                    aria-label="{{ $photo->caption ?: $album->title }}">
                                                <img src="{{ $photo->url }}" alt="{{ $photo->caption ?: $album->title }}" loading="lazy">
                                                <span class="gallery-overlay"><i class="bi bi-arrows-fullscreen"></i></span>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="hmif-card p-5 text-center text-secondary">
                            <i class="bi bi-images fs-2 d-block mb-2"></i>
                            Belum ada album galeri yang dipublikasikan.
                        </div>
                    </div>
                @endforelse
            </div>

            <div class="mt-5">{{ $albums->links() }}</div>
        </div>
    </section>
@endsection
