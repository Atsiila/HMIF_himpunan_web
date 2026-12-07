@extends('layouts.public')

@section('title', $article->title . ' — ' . ($site['site_short_name'] ?? 'HMIF'))
@section('meta_description', Str::limit($article->excerpt ?: \App\Support\Html::toText($article->content, 200), 160))

@section('content')
    <article>
        <header class="hmif-hero" style="min-height:52vh">
            <div class="hero-grid"></div>
            <div class="hero-shape s1 hero-decor"></div>
            <div class="container position-relative">
                <div class="row justify-content-center text-center">
                    <div class="col-lg-10">
                        @if ($article->category)
                            <span class="hero-intro-item badge rounded-pill text-uppercase mb-3"
                                  style="background:{{ $article->category->color ?: 'var(--hmif-electric)' }};color:#fff;letter-spacing:.14em;font-size:.7rem;padding:.5rem 1rem">
                                {{ $article->category->name }}
                            </span>
                        @endif
                        <h1 class="display-font fw-bold hero-intro-item mb-3" style="font-size:clamp(1.8rem,4.4vw,3rem)">{!! e($article->title) !!}</h1>
                        <div class="hero-intro-item d-flex flex-wrap justify-content-center gap-3 small text-white-50">
                            <span><i class="bi bi-person-circle me-1"></i>{{ $article->author?->name ?? 'Redaksi HMIF' }}</span>
                            <span><i class="bi bi-calendar3 me-1"></i>{{ $article->published_at?->translatedFormat('d F Y') }}</span>
                            <span><i class="bi bi-eye me-1"></i>{{ number_format($article->views, 0, ',', '.') }} pembaca</span>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <section class="section pt-0">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        @if ($article->cover)
                            <div class="img-zoom-wrap gs_img_reveal mb-5 ratio ratio-16x9">
                                <img src="{{ $article->cover_url }}" alt="{{ $article->title }}" class="object-fit-cover">
                            </div>
                        @endif

                        <div class="hmif-card p-4 p-lg-5 gs_reveal">
                            @if ($article->excerpt)
                                <p class="lead text-secondary border-start border-4 border-primary ps-3">{!! e($article->excerpt) !!}</p>
                            @endif

                            <div class="article-body">
                                {!! \App\Support\Html::sanitize($article->content) !!}
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2 border-top pt-4 mt-4">
                                <span class="small fw-semibold text-secondary me-1">Bagikan:</span>
                                @php $share = urlencode($article->title); $link = urlencode(route('public.articles.show', $article->slug)); @endphp
                                <a class="btn btn-sm btn-outline-primary rounded-pill" target="_blank" rel="noopener"
                                   href="https://wa.me/?text={{ $share }}%20{{ $link }}" data-no-transition><i class="bi bi-whatsapp"></i> WhatsApp</a>
                                <a class="btn btn-sm btn-outline-primary rounded-pill" target="_blank" rel="noopener"
                                   href="https://www.facebook.com/sharer/sharer.php?u={{ $link }}" data-no-transition><i class="bi bi-facebook"></i></a>
                                <a class="btn btn-sm btn-outline-primary rounded-pill" target="_blank" rel="noopener"
                                   href="https://twitter.com/intent/tweet?url={{ $link }}&text={{ $share }}" data-no-transition><i class="bi bi-twitter-x"></i></a>
                                <span class="ms-auto small text-secondary">{{ ucfirst($article->type) }}</span>
                            </div>
                        </div>

                        @if ($related->isNotEmpty())
                            <div class="mt-5">
                                <x-public.section-head eyebrow="Artikel Terkait" title="Bacaan selanjutnya" />
                                <div class="row g-4">
                                    @foreach ($related as $item)
                                        <div class="col-md-4"><x-public.article-card :article="$item" /></div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="text-center mt-5">
                            <a href="{{ route('public.articles') }}" class="btn btn-outline-primary rounded-pill" data-no-transition>
                                <i class="bi bi-arrow-left me-1"></i> Semua Berita
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </article>
@endsection
