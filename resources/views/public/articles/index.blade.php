@extends('layouts.public')

@section('title', 'Berita & Artikel — ' . ($site['site_short_name'] ?? 'HMIF'))

@section('content')
    <x-public.page-hero eyebrow="Ruang Baca" title="Berita &amp; Artikel"
        text="Kabar terbaru, liputan kegiatan, dan tulisan dari pengurus serta anggota HMIF."
        :crumbs="['Beranda' => route('public.home'), 'Berita' => '#']" />

    <section class="section">
        <div class="container">
            <form method="GET" class="hmif-card p-3 p-lg-4 mb-5 gs_reveal" role="search">
                <div class="row g-3 align-items-center">
                    <div class="col-md-5">
                        <label class="visually-hidden" for="q">Cari berita</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari judul atau isi berita…">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="visually-hidden" for="jenis">Jenis</label>
                        <select name="jenis" id="jenis" class="form-select" data-auto-submit>
                            <option value="">Semua jenis</option>
                            @foreach (['berita' => 'Berita', 'artikel' => 'Artikel', 'pengumuman' => 'Pengumuman'] as $key => $label)
                                <option value="{{ $key }}" @selected(request('jenis') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button class="btn btn-primary rounded-pill">Cari</button>
                    </div>
                    <div class="col-md-2 text-md-end small text-secondary">
                        {{ $articles->total() }} tulisan
                    </div>
                </div>
            </form>

            <div class="d-flex flex-wrap gap-2 mb-5 gs_reveal">
                <a href="{{ route('public.articles', request(['q' => null, 'jenis' => null])) }}"
                   class="btn btn-sm rounded-pill {{ ! request('kategori') ? 'btn-primary' : 'btn-outline-primary' }}">Semua Kategori</a>
                @foreach ($categories as $category)
                    <a href="{{ route('public.articles', request(['kategori' => $category->slug, 'q' => null, 'jenis' => null])) }}"
                       class="btn btn-sm rounded-pill {{ request('kategori') === $category->slug ? 'btn-primary' : 'btn-outline-primary' }}"
                       style="{{ $category->color ? 'border-color:' . $category->color : '' }}">{{ $category->name }}</a>
                @endforeach
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="row g-4">
                        @forelse ($articles as $article)
                            <div class="col-md-6"><x-public.article-card :article="$article" /></div>
                        @empty
                            <div class="col-12">
                                <div class="hmif-card p-5 text-center text-secondary">
                                    <i class="bi bi-newspaper fs-2 d-block mb-2"></i>
                                    Belum ada berita atau artikel yang cocok dengan pencarian.
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <div class="mt-5">{{ $articles->links() }}</div>
                </div>

                <aside class="col-lg-4">
                    <div class="hmif-card p-4 gs_reveal" style="position:sticky;top:100px">
                        <h2 class="display-font h5 mb-3"><i class="bi bi-fire text-primary me-1"></i> Paling Dibaca</h2>
                        @forelse ($populer as $item)
                            <a href="{{ route('public.articles.show', $item->slug) }}" class="d-flex gap-3 text-decoration-none mb-3 pop-item">
                                <img src="{{ $item->cover_url }}" alt="" width="64" height="64" class="rounded-3 flex-shrink-0 object-fit-cover" loading="lazy">
                                <span>
                                    <span class="d-block fw-semibold text-dark small">{{ Str::limit($item->title, 62) }}</span>
                                    <span class="small text-secondary">{{ $item->published_at?->translatedFormat('d F Y') }} · {{ number_format($item->views, 0, ',', '.') }} kali</span>
                                </span>
                            </a>
                        @empty
                            <p class="small text-secondary mb-0">Belum ada data pembaca.</p>
                        @endforelse
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
