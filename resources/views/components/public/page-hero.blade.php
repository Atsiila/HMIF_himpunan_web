@props(['eyebrow' => null, 'title', 'text' => null, 'crumbs' => []])

<section class="hmif-hero" style="min-height:44vh;padding:124px 0 72px">
    <div class="hero-grid"></div>
    <canvas class="hero-constellation" aria-hidden="true"></canvas>
    <div class="hero-shape s1 hero-decor"></div>
    <div class="hero-shape s2 hero-decor"></div>
    <div class="container position-relative">
        <div class="row justify-content-center text-center">
            <div class="col-lg-9">
                @if ($eyebrow)
                    <span class="hero-intro-badge text-uppercase gs_text mb-2 d-inline-block" style="letter-spacing:.2em;font-size:.75rem;font-weight:700;color:var(--hmif-electric-2)">{{ $eyebrow }}</span>
                @endif
                <h1 class="display-font fw-bold hero-intro-item mb-3" style="font-size:clamp(2.1rem,5vw,3.4rem)">{!! $title !!}</h1>
                @if ($text)
                    <p class="hero-intro-item text-white-50 mb-4 lead">{{ $text }}</p>
                @endif
                @if ($crumbs)
                    <nav class="hero-intro-item d-inline-block" aria-label="breadcrumb">
                        <ol class="breadcrumb hero-breadcrumb-glass justify-content-center mb-0 small">
                            @foreach ($crumbs as $label => $url)
                                @if ($loop->last)
                                    <li class="breadcrumb-item active text-white">{{ $label }}</li>
                                @else
                                    <li class="breadcrumb-item"><a href="{{ $url }}" class="text-white-50 text-decoration-none">{{ $label }}</a></li>
                                @endif
                            @endforeach
                        </ol>
                    </nav>
                @endif
            </div>
        </div>
    </div>
</section>
