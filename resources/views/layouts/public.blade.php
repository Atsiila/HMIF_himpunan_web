<!DOCTYPE html>
<html lang="id" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', ($site['site_name'] ?? 'HMIF') . ' — ' . ($site['site_tagline'] ?? 'Himpunan Mahasiswa Teknik Informatika'))</title>
    <meta name="description" content="@yield('meta_description', $site['site_description'] ?? 'Website resmi Himpunan Mahasiswa Teknik Informatika.')">

    <link rel="icon" href="{{ \App\Models\Setting::url('site_favicon', asset('images/logo-placeholder.svg')) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/sass/public.scss', 'resources/js/public.js'])

    <style>
        :root {
            --hmif-navy: {{ $site['theme_nav'] ?? '#0b1533' }};
            --hmif-electric: {{ $site['theme_primary'] ?? '#2f81fd' }};
            --hmif-electric-2: {{ $site['theme_accent'] ?? '#38bdf8' }};
        }
    </style>
</head>
<body class="hmif-public">
<script>document.documentElement.classList.remove('no-js');</script>

<div id="hmif-loader" aria-hidden="true">
    <div class="loader-mark">
        <img src="{{ \App\Models\Setting::url('site_logo', asset('images/logo-placeholder.svg')) }}" alt="" width="48" height="48" onerror="this.replaceWith(Object.assign(document.createElement('span'),{textContent:'HMIF'}))">
    </div>
    <div class="loader-bar"><span></span></div>
    <div class="small text-white-50" style="letter-spacing:.2em;font-size:.7rem;">MEMUAT</div>
</div>

<div class="transition-veil" aria-hidden="true"></div>

@include('partials.public.navbar')

<main class="page-content">
    @yield('content')
</main>

@include('partials.public.footer')

<button type="button" id="hmif-back-top" class="hmif-back-top" aria-label="Kembali ke atas">
    <svg viewBox="0 0 50 50" aria-hidden="true">
        <circle class="ring-track" cx="25" cy="25" r="22"></circle>
        <circle class="ring-progress" cx="25" cy="25" r="22"></circle>
    </svg>
    <i class="bi bi-arrow-up"></i>
</button>

<div id="hmif-cmd-backdrop" class="hmif-cmd-backdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Navigasi cepat">
    <div class="hmif-cmd-dialog">
        <div class="hmif-cmd-input-wrap">
            <i class="bi bi-search text-info"></i>
            <input type="search" id="hmif-cmd-input" placeholder="Cari halaman atau informasi HMIF..." autocomplete="off">
            <kbd class="small opacity-75">ESC</kbd>
        </div>
        <div class="hmif-cmd-list">
            @foreach ([
                ['Beranda', 'Halaman utama HMIF', 'bi-house', route('public.home')],
                ['Profil Organisasi', 'Sejarah, visi, dan misi', 'bi-bank', route('public.profile')],
                ['Struktur Organisasi', 'Formasi kepengurusan aktif', 'bi-diagram-2', route('public.structure')],
                ['Divisi', 'Lini kerja dan bidang HMIF', 'bi-grid', route('public.departments')],
                ['Program Kerja', 'Progres dan rencana kerja', 'bi-rocket-takeoff', route('public.programs')],
                ['Kegiatan & Event', 'Agenda dan pendaftaran acara', 'bi-calendar-event', route('public.events')],
                ['Berita & Artikel', 'Kabar terbaru dan tulisan', 'bi-newspaper', route('public.articles')],
                ['Galeri Dokumentasi', 'Album foto kegiatan', 'bi-images', route('public.gallery')],
                ['Prestasi Mahasiswa', 'Capaian dan penghargaan', 'bi-trophy', route('public.achievements')],
                ['Kirim Aspirasi', 'Sampaikan saran untuk HMIF', 'bi-chat-heart', route('public.aspiration')],
                ['Kontak & Hubungi Kami', 'Informasi kontak resmi', 'bi-envelope', route('public.contact')],
            ] as [$label, $desc, $icon, $url])
                <a href="{{ $url }}" class="hmif-cmd-item">
                    <span class="d-flex align-items-center gap-3">
                        <i class="bi {{ $icon }} text-info fs-5"></i>
                        <span>
                            <span class="d-block fw-semibold">{{ $label }}</span>
                            <small class="text-white-50">{{ $desc }}</small>
                        </span>
                    </span>
                    <i class="bi bi-arrow-right opacity-50"></i>
                </a>
            @endforeach
        </div>
    </div>
</div>

@if (session('success'))
    <div data-flash="{{ session('success') }}" data-type="success" hidden></div>
@endif
@if (session('error'))
    <div data-flash="{{ session('error') }}" data-type="error" hidden></div>
@endif
@if ($errors->any())
    <div data-flash="{{ $errors->first() }}" data-type="error" hidden></div>
@endif

@stack('scripts')
</body>
</html>
