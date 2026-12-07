@props(['article', 'featured' => false])

<article class="hmif-card h-100 overflow-hidden d-flex flex-column gs_reveal" data-tilt>
    <a href="{{ route('public.articles.show', $article->slug) }}" class="img-zoom-wrap d-block ratio {{ $featured ? 'ratio-21x9' : 'ratio-16x9' }}" tabindex="-1" aria-hidden="true">
        <img src="{{ $article->cover_url }}"
             alt="{{ $article->title }}" class="w-100 h-100 object-fit-cover" loading="lazy">
    </a>
    <div class="p-3 p-lg-4 d-flex flex-column flex-grow-1">
        <div class="d-flex align-items-center gap-2 small text-secondary mb-2">
            @if ($article->category)
                <span class="badge rounded-pill text-bg-primary">{{ $article->category->name }}</span>
            @endif
            <span>{{ $article->published_at?->translatedFormat('d F Y') }}</span>
            <span class="ms-auto"><i class="bi bi-eye"></i> {{ number_format($article->views, 0, ',', '.') }}</span>
        </div>
        <h3 class="h5 display-font mb-2">
            <a href="{{ route('public.articles.show', $article->slug) }}" class="text-decoration-none text-dark stretched-link">{{ $article->title }}</a>
        </h3>
        <p class="text-secondary small mb-3 flex-grow-1">{{ Str::limit($article->excerpt ?? strip_tags($article->content), $featured ? 180 : 120) }}</p>
        <span class="small fw-semibold text-primary hmif-arrow-link">Baca selengkapnya <i class="bi bi-arrow-right"></i></span>
    </div>
</article>
