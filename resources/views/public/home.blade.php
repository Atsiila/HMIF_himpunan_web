@extends('layouts.public')

@section('content')
    {{-- 1. HERO --}}
    <section class="hmif-hero" id="beranda">
        <div class="hero-grid"></div>
        <canvas class="hero-constellation" id="hero-constellation" aria-hidden="true"></canvas>
        <div class="hero-shape s1 hero-decor"></div>
        <div class="hero-shape s2 hero-decor"></div>

        <div class="container position-relative">
            <div class="row align-items-center">
                <div class="col-lg-7">
                    <div class="hero-intro-item d-flex align-items-center gap-3 mb-4">
                        <img src="{{ \App\Models\Setting::url('site_logo', asset('images/logo-placeholder.svg')) }}"
                             alt="Logo {{ $site['site_short_name'] ?? 'HMIF' }}" width="68" height="68" class="rounded-3"
                             style="background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.18);padding:6px">
                        <span class="text-uppercase" style="letter-spacing:.24em;font-size:.78rem;color:var(--hmif-electric-2)">
                            {{ $site['site_name'] ?? 'HMIF' }}
                        </span>
                    </div>

                    <h1 class="display-font fw-bold hero-intro-item mb-3" style="font-size:clamp(2.3rem,6vw,4.2rem);line-height:1.05">
                        {{ $site['hero_title'] ?? $site['site_name'] ?? 'HMIF' }}
                        <span class="d-block text-gradient">{{ $site['site_tagline'] ?? '' }}</span>
                    </h1>

                    <p class="hero-intro-item lead text-white-50 mb-4" style="max-width:640px">
                        {{ $site['hero_subtitle'] ?? '' }}
                    </p>

                    <div class="hero-intro-item hero-actions d-flex flex-wrap gap-2 gap-sm-3">
                        <a href="{{ route('public.profile') }}" class="btn btn-lg rounded-pill px-4 btn-hero-primary btn-glow">
                            <i class="bi bi-info-circle me-1"></i> Profil Organisasi
                        </a>
                        <a href="{{ route('public.events') }}" class="btn btn-lg rounded-pill px-4 btn-hero-ghost">
                            Kegiatan &amp; Pendaftaran
                        </a>
                        <a href="{{ route('public.contact') }}" class="btn btn-lg rounded-pill px-4 btn-hero-ghost">
                            Bergabung
                        </a>
                    </div>
                </div>

                {{-- Komposisi 3D interaktif: maskot robot .glb dengan Three.js + glassmorphism stage. --}}
                <div class="col-lg-5 mt-4 mt-lg-0">
                    <div class="hero-stage hero-decor">
                        <div class="hero-stage-inner">
                            <div class="hero-glow"></div>
                            <div class="hero-3d-skeleton" aria-hidden="true">
                                <div class="hmif-skeleton rounded-circle" style="width:200px;height:200px;opacity:.35"></div>
                            </div>
                            <div id="hero-3d-viewer" class="hero-3d-viewer" data-model-url="{{ asset('models/cyber-mascot.glb') }}" aria-label="Maskot 3D interaktif HMIF"></div>
                            <span class="hero-3d-hint"><i class="bi bi-hand-index-thumb d-lg-none"></i><i class="bi bi-arrows-move d-none d-lg-inline"></i> <span class="d-lg-none">Tap untuk sapa 3D</span><span class="d-none d-lg-inline">Drag untuk putar 3D</span></span>
                            <span class="hero-chip" style="--x:-4%;--y:8%;--z:60px;--delay:-1s"><i class="bi bi-cpu"></i> Informatika</span>
                            <span class="hero-chip" style="--x:72%;--y:14%;--z:40px;--delay:-3s"><i class="bi bi-people"></i> Komunitas</span>
                            <span class="hero-chip" style="--x:-2%;--y:78%;--z:80px;--delay:-5s"><i class="bi bi-trophy"></i> Prestasi</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <a href="#profil" class="hero-scroll-pill position-absolute bottom-0 start-50 translate-middle-x mb-4 text-decoration-none hero-intro-item"
           aria-label="Gulir ke bawah">
            <i class="bi bi-mouse"></i> <span class="small fw-semibold">Gulir</span>
        </a>
    </section>

    {{-- 2. TENTANG --}}
    <section class="section" id="profil">
        <div class="container">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6 gs_reveal">
                    <span class="section-eyebrow mb-3 d-inline-flex"><i class="bi bi-bank"></i> Tentang Kami</span>
                    <h2 class="section-title fs-1 mb-3 gs_text_reveal">{{ $site['site_short_name'] ?? 'HMIF' }} dalam satu pandangan</h2>
                    <p class="text-secondary">{{ Str::limit((string) ($site['site_description'] ?? ''), 260) }}</p>
                    <ul class="list-unstyled mb-4">
                        @foreach ([
                            'Pengembangan kompetensi akademik & profesional',
                            'Ruang organisasi, kepemimpinan, dan kolaborasi',
                            'Jejaring alumni, industri, dan komunitas',
                        ] as $point)
                            <li class="d-flex gap-2 mb-2"><i class="bi bi-check2-circle text-primary"></i><span>{{ $point }}</span></li>
                        @endforeach
                    </ul>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="{{ route('public.profile') }}" class="btn btn-primary rounded-pill px-4">Sejarah, Visi &amp; Misi</a>
                        <a href="{{ route('public.structure') }}" class="btn btn-outline-primary rounded-pill px-4">Struktur Organisasi</a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="row g-3 gs_stagger" data-stagger="0.1">
                        @foreach ([
                            ['bi-people', 'Anggota', 'Ratusan mahasiswa aktif dari berbagai angkatan.'],
                            ['bi-diagram-3', 'Divisi', 'Pembagian kerja jelas dan terukur.'],
                            ['bi-rocket', 'Program Kerja', 'Dari pelatihan, kompetisi, hingga pengabdian.'],
                            ['bi-shield-check', 'Tata Kelola Rapi', 'Data kepengurusan tersimpan per periode.'],
                        ] as [$icon, $title, $text])
                            <div class="col-sm-6">
                                <div class="hmif-card p-4 h-100" data-tilt>
                                    <span class="hmif-card-icon fs-4"><i class="bi {{ $icon }}"></i></span>
                                    <h3 class="h6 display-font mt-3 mb-1">{!! $title !!}</h3>
                                    <p class="small text-secondary mb-0">{{ $text }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. STATISTIK --}}
    @if (($site['home_show_statistics'] ?? '1') == '1')
        <section class="section pt-0">
            <div class="container">
                <div class="row g-4 gs_stagger" data-stagger="0.14">
                    @foreach ($statistics as $stat)
                        <div class="col-6 col-lg-3">
                            <div class="hmif-card stat-card h-100" data-tilt>
                                <i class="bi {{ $stat['icon'] }} fs-2 text-primary mb-2 d-block"></i>
                                <div class="stat-value"><span data-counter="{{ $stat['value'] }}">0</span></div>
                                <div class="stat-label">{{ $stat['label'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 4. PREVIEW STRUKTUR ORGANISASI --}}
    <section class="section">
        <div class="container">
            <div class="row align-items-end mb-5">
                <div class="col-lg-8 gs_reveal">
                    <span class="section-eyebrow mb-3 d-inline-flex"><i class="bi bi-diagram-2"></i> Kepengurusan</span>
                    <h2 class="section-title fs-1 mb-0 gs_text_reveal">Formasi {{ $period?->name ?? 'Periode Aktif' }}</h2>
                </div>
                <div class="col-lg-4 text-lg-end gs_reveal">
                    <a href="{{ route('public.structure') }}" class="btn btn-outline-primary rounded-pill">Lihat struktur lengkap <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>

            @if (count($structure))
                <div class="org-chart">
                    <div class="org-row justify-content-center">
                        @foreach ($structure as $item)
                            <x-public.org-node :node="$item" :top="$loop->first" />
                        @endforeach
                    </div>
                </div>
            @else
                <div class="hmif-card p-5 text-center text-secondary gs_reveal">
                    Struktur organisasi belum dipublikasikan. Data akan muncul otomatis setelah pengurus periode aktif diisi.
                </div>
            @endif
        </div>
    </section>

    {{-- 5. DEPARTEMEN --}}
    @if (($site['home_show_departments'] ?? '1') == '1')
        <section class="section section-glass-band">
            <div class="container">
                {{-- departemens -list --}}
                <x-public.section-head eyebrow="Divisi" title="Lini kerja yang <span class='text-gradient'>saling terhubung</span>"
                    text="Setiap divisi punya program kerja, pengurus, dan penanggung jawab yang jelas." center />

                <div class="row g-4 gs_stagger" data-stagger="0.1">
                    @foreach ($departments as $department)
                        <div class="col-md-6 col-lg-4">
                            <x-public.department-card :department="$department" />
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 6. PROGRAM KERJA --}}
    <section class="section">
        <div class="container">
            <x-public.section-head eyebrow="Program Kerja" title="Rencana kerja yang sedang berjalan"
                text="Status dan progres dibaca langsung dari basis data kepengurusan." />
            <div class="row g-4 gs_stagger" data-stagger="0.08">
                @forelse ($programs as $program)
                    <div class="col-md-6 col-lg-4">
                        <x-public.program-card :program="$program" />
                    </div>
                @empty
                    <div class="col-12"><div class="hmif-card p-5 text-center text-secondary">Belum ada program kerja yang dipublikasikan.</div></div>
                @endforelse
            </div>
            <div class="text-center mt-4 gs_reveal">
                <a href="{{ route('public.programs') }}" class="btn btn-primary rounded-pill px-4">Semua Program Kerja</a>
            </div>
        </div>
    </section>

    {{-- 7. KEGIATAN TERBARU --}}
    <section class="section pt-0">
        <div class="container">
            <div class="row align-items-end mb-5">
                <div class="col-lg-8 gs_reveal">
                    <span class="section-eyebrow mb-3 d-inline-flex"><i class="bi bi-calendar-event"></i> Kegiatan</span>
                    <h2 class="section-title fs-1 mb-0 gs_text_reveal">Aktivitas terbaru &amp; yang akan datang</h2>
                </div>
                <div class="col-lg-4 text-lg-end gs_reveal">
                    <span class="badge rounded-pill text-bg-primary mb-1 d-inline-flex align-items-center gap-2 px-3 py-2">
                        <span class="hmif-pulse-dot" aria-hidden="true"></span>
                        {{ $upcomingCount }} kegiatan terjadwal
                    </span>
                    <div><a href="{{ route('public.events') }}" class="btn btn-sm btn-outline-primary rounded-pill mt-2 hmif-arrow-link">Lihat semua <i class="bi bi-arrow-right"></i></a></div>
                </div>
            </div>
            <div class="row g-4 gs_stagger" data-stagger="0.1">
                @forelse ($events as $event)
                    <div class="col-md-6 col-lg-4"><x-public.event-card :event="$event" /></div>
                @empty
                    <div class="col-12"><div class="hmif-card p-5 text-center text-secondary">Belum ada kegiatan yang dipublikasikan.</div></div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 8. BERITA --}}
    <section class="section section-glass-band">
        <div class="container">
            <div class="row align-items-end mb-5">
                <div class="col-lg-8 gs_reveal">
                    <span class="section-eyebrow mb-3 d-inline-flex"><i class="bi bi-newspaper"></i> Berita &amp; Artikel</span>
                    <h2 class="section-title fs-1 mb-0 gs_text_reveal">Kabar terbaru dari kami</h2>
                </div>
                <div class="col-lg-4 text-lg-end gs_reveal">
                    <a href="{{ route('public.articles') }}" class="btn btn-outline-primary rounded-pill">Semua Berita <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
            <div class="row g-4">
                @if ($featured)
                    <div class="col-lg-6"><x-public.article-card :article="$featured" featured /></div>
                @endif
                <div class="{{ $featured ? 'col-lg-6' : 'col-12' }}">
                    <div class="row g-4 h-100 gs_stagger" data-stagger="0.1">
                        @foreach ($articles->take($featured ? 4 : 6) as $article)
                            <div class="col-md-6"><x-public.article-card :article="$article" /></div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 9. GALERI INTERAKTIF --}}
    @if (($site['home_show_gallery'] ?? '1') == '1')
        <section class="section">
            <div class="container">
                <x-public.section-head eyebrow="Dokumentasi" title="Momen yang <span class='text-gradient'>terdokumentasi</span>"
                    text="Klik foto untuk melihat ukuran penuh. Gunakan filter untuk menyaring kategori." center />

                @php $photos = $albums->flatMap(fn ($a) => $a->photos->map(fn ($p) => (object) ['url' => $p->url, 'album' => $a->title, 'category' => $a->category, 'caption' => $p->caption])); @endphp

                @if ($photos->count())
                    <div class="d-flex flex-wrap justify-content-center gap-2 mb-4 gs_reveal">
                        <button type="button" class="btn btn-sm rounded-pill btn-primary active" data-gallery-filter="all" data-gallery-group="home">Semua</button>
                        @foreach ($photos->pluck('category')->filter()->unique() as $category)
                            <button type="button" class="btn btn-sm rounded-pill btn-outline-primary" data-gallery-filter="{{ $category }}" data-gallery-group="home">{{ ucfirst($category) }}</button>
                        @endforeach
                    </div>

                    <div class="gallery-grid row g-3">
                        @foreach ($photos->take(12) as $photo)
                            <div class="col-6 col-md-4 col-lg-3" data-gallery-item data-gallery-group="home" data-gallery-tags="{{ $photo->category }}">
                                <button type="button" class="gallery-item" data-lightbox="{{ $photo->url }}" aria-label="Perbesar foto {{ $photo->caption }}">
                                    <img src="{{ $photo->url }}" alt="{{ $photo->caption ?: $photo->album }}" loading="lazy">
                                    <span class="gallery-overlay"><span class="small">{{ $photo->album }}</span></span>
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <div class="text-center mt-4 gs_reveal">
                        <a href="{{ route('public.gallery') }}" class="btn btn-primary rounded-pill px-4">Jelajahi Galeri</a>
                    </div>
                @else
                    <div class="hmif-card p-5 text-center text-secondary gs_reveal">Dokumentasi foto segera ditampilkan di sini.</div>
                @endif
            </div>
        </section>
    @endif

    {{-- 10. PRESTASI --}}
    @if (($site['home_show_achievements'] ?? '1') == '1')
        <section class="section section-glass-band">
            <div class="container">
                <x-public.section-head eyebrow="Prestasi" title="Capaian yang kami banggakan" center />
                <div class="row g-4 gs_stagger" data-stagger="0.12">
                    @forelse ($achievements as $achievement)
                        <div class="col-md-6 col-lg-3">
                            <div class="hmif-card p-4 h-100 d-flex flex-column" data-tilt>
                                <span class="hmif-card-icon fs-4 text-warning" style="background:rgba(245,158,11,.14);border-color:rgba(245,158,11,.25)"><i class="bi bi-trophy-fill"></i></span>
                                <h3 class="h6 display-font mt-3 mb-1">{{ $achievement->title }}</h3>
                                <p class="small text-secondary mb-2">{{ $achievement->description }}</p>
                                <div class="small text-secondary mt-auto">
                                    <span class="badge text-bg-light">{{ ucfirst($achievement->level) }}</span>
                                    {{ $achievement->achieved_at->translatedFormat('F Y') }}
                                    @if ($achievement->member)<div class="mt-1"><i class="bi bi-person"></i> {{ $achievement->member->full_name }}</div>@endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12"><div class="hmif-card p-5 text-center text-secondary">Belum ada prestasi yang dipublikasikan.</div></div>
                    @endforelse
                </div>
            </div>
        </section>
    @endif

    {{-- 10.5. KERJA SAMA & MITRA (Hanya tampil jika ada data tayang; bila kosong tidak merender apa pun) --}}
    @if ($partnerships->isNotEmpty())
        @php
            $marqueeRepeat = max(1, (int) ceil(6 / $partnerships->count()));
            $marqueeDuration = max(20, $partnerships->count() * $marqueeRepeat * 4);
        @endphp
        <section class="section" id="kerja-sama">
            <div class="container">
                <x-public.section-head eyebrow="Kerja Sama" title="Kolaborasi &amp; <span class='text-gradient'>Mitra Kami</span>"
                    text="Instansi, perusahaan, komunitas, dan media partner yang bertumbuh bersama kami." center />
            </div>

            <div class="hmif-marquee" style="--marquee-duration: {{ $marqueeDuration }}s">
                <div class="hmif-marquee-track">
                    @for ($copy = 0; $copy < 2; $copy++)
                        <div class="hmif-marquee-group" @if ($copy === 1) aria-hidden="true" @endif>
                            @for ($r = 0; $r < $marqueeRepeat; $r++)
                                @foreach ($partnerships as $partner)
                                    @php $tag = $partner->website_url ? 'a' : 'div'; @endphp
                                    <{{ $tag }}
                                        @if ($partner->website_url)
                                            href="{{ $partner->website_url }}" target="_blank" rel="noopener noreferrer"
                                            @if ($copy === 1) tabindex="-1" @endif
                                        @endif
                                        class="hmif-partner-card text-decoration-none">
                                        <span class="hmif-partner-logo">
                                            @if ($partner->logo_url)
                                                <img src="{{ $partner->logo_url }}" alt="{{ $partner->name }}" loading="lazy">
                                            @else
                                                <span class="hmif-partner-initials">{{ $partner->initials }}</span>
                                            @endif
                                        </span>
                                        <span class="hmif-partner-info">
                                            <span class="hmif-partner-name">{{ $partner->name }}</span>
                                            <span class="hmif-partner-meta">
                                                <span class="hmif-partner-badge">{{ $partner->category_label }}</span>
                                                @if ($partner->description)
                                                    <span class="hmif-partner-desc">{{ Str::limit($partner->description, 44) }}</span>
                                                @endif
                                            </span>
                                        </span>
                                        @if ($partner->website_url)
                                            <i class="bi bi-arrow-up-right hmif-partner-ext" aria-hidden="true"></i>
                                        @endif
                                    </{{ $tag }}>
                                @endforeach
                            @endfor
                        </div>
                    @endfor
                </div>
            </div>
        </section>
    @endif

    {{-- 11. CTA --}}
    <section class="section">
        <div class="container">
            <div class="hmif-cta p-4 p-md-5 text-center gs_reveal" data-parallax="-24">
                <i class="bi bi-stars fs-2 text-warning mb-3 d-block"></i>
                <h2 class="display-font fw-bold mb-2" style="color:#fff">Ingin tumbuh bersama kami?</h2>
                <p class="text-white-50 mb-4" style="max-width:620px;margin-inline:auto">
                    Kirim pertanyaan, aspirasi, atau undangan kerjasama. Pengurus akan menindaklanjuti lewat kanal resmi organisasi.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="{{ route('public.contact') }}" class="btn btn-lg rounded-pill px-4 btn-hero-primary btn-glow">Hubungi Kami</a>
                    <a href="{{ route('public.aspiration') }}" class="btn btn-lg rounded-pill px-4 btn-hero-ghost">Kirim Aspirasi</a>
                </div>
            </div>
        </div>
    </section>
@endsection
