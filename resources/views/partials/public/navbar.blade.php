<nav class="navbar navbar-expand-lg navbar-dark fixed-top hmif-navbar" id="hmifNavbar">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('public.home') }}">
            <img src="{{ \App\Models\Setting::url('site_logo', asset('images/logo-placeholder.svg')) }}" alt="{{ $site['site_name'] ?? 'HMIF' }}" width="40" height="40"
                 onerror="this.src='{{ asset('images/logo-placeholder.svg') }}'">
            <span class="d-flex flex-column lh-1">
                <span class="fw-bold">{{ $site['site_short_name'] ?? 'HMIF' }}</span>
                <small class="d-none d-sm-block opacity-75" style="font-size:.62rem;letter-spacing:.14em;">TEKNIK INFORMATIKA</small>
            </span>
        </a>

        <div class="d-flex align-items-center gap-2 d-lg-none">
            <button type="button" class="hmif-cmd-trigger px-2 py-2" data-cmd-open aria-label="Pencarian cepat" style="min-width:44px;min-height:44px;justify-content:center">
                <i class="bi bi-search fs-6"></i>
            </button>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('public.home') ? 'active' : '' }}" href="{{ route('public.home') }}">Beranda</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('public.profile') ? 'active' : '' }}" href="{{ route('public.profile') }}">Profil</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ request()->routeIs('public.structure', 'public.archive', 'public.departments*', 'public.programs*') ? 'active' : '' }}"
                       href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Organisasi</a>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><a class="dropdown-item" href="{{ route('public.structure') }}">Struktur Organisasi</a></li>
                        <li><a class="dropdown-item" href="{{ route('public.departments') }}">Divisi</a></li>
                        <li><a class="dropdown-item" href="{{ route('public.programs') }}">Program Kerja</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('public.archive') }}">Arsip Kepengurusan</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('public.events*') ? 'active' : '' }}" href="{{ route('public.events') }}">Kegiatan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('public.articles*') ? 'active' : '' }}" href="{{ route('public.articles') }}">Berita</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('public.gallery*') ? 'active' : '' }}" href="{{ route('public.gallery') }}">Galeri</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('public.achievements') ? 'active' : '' }}" href="{{ route('public.achievements') }}">Prestasi</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('public.contact') ? 'active' : '' }}" href="{{ route('public.contact') }}">Kontak</a>
                </li>
                <li class="nav-item ms-lg-2 mt-2 mt-lg-0 d-flex align-items-center gap-2">
                    <button type="button" class="hmif-cmd-trigger d-none d-lg-inline-flex" data-cmd-open aria-label="Pencarian cepat">
                        <i class="bi bi-search"></i>
                        <span class="d-xl-inline">Cari</span>
                        <kbd>Ctrl+K</kbd>
                    </button>
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                       class="btn btn-sm btn-hero-primary rounded-pill px-3 w-100 w-lg-auto">
                        <i class="bi bi-box-arrow-in-right me-1"></i>{{ auth()->check() ? 'Dashboard' : 'Login' }}
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
