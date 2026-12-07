<footer class="hmif-footer pt-5">
    <div class="container pb-4">
        <div class="row g-4 gy-5">
            <div class="col-12 col-lg-4">
                <a href="{{ route('public.home') }}" class="d-flex align-items-center gap-2 text-decoration-none mb-3">
                    <img src="{{ \App\Models\Setting::url('site_logo', asset('images/logo-placeholder.svg')) }}" alt="" width="46" height="46">
                    <span class="footer-title fs-5">{{ $site['site_name'] ?? 'HMIF' }}</span>
                </a>
                <p class="small mb-4" style="max-width: 34rem;">
                    {{ $site['footer_description'] ?? $site['site_description'] ?? 'Himpunan mahasiswa yang mewadahi pengembangan soft skill, kompetensi teknis, dan jejaring profesional mahasiswa Teknik Informatika.' }}
                </p>
                <div class="footer-social d-flex gap-2">
                    @foreach ([
                        'instagram' => ['bi-instagram', 'site_instagram'],
                        'youtube' => ['bi-youtube', 'site_youtube'],
                        'tiktok' => ['bi-tiktok', 'site_tiktok'],
                        'linkedin' => ['bi-linkedin', 'site_linkedin'],
                        'github' => ['bi-github', 'site_github'],
                    ] as $label => [$icon, $key])
                        @if (!empty($site[$key]))
                            <a href="{{ $site[$key] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }}">
                                <i class="bi {{ $icon }}"></i>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="col-6 col-lg-2">
                <h6 class="footer-title mb-3">Navigasi</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="{{ route('public.home') }}">Beranda</a></li>
                    <li><a href="{{ route('public.profile') }}">Profil HMIF</a></li>
                    <li><a href="{{ route('public.structure') }}">Struktur Organisasi</a></li>
                    <li><a href="{{ route('public.departments') }}">Divisi</a></li>
                    <li><a href="{{ route('public.programs') }}">Program Kerja</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-2">
                <h6 class="footer-title mb-3">Aktivitas</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="{{ route('public.events') }}">Kegiatan</a></li>
                    <li><a href="{{ route('public.articles') }}">Berita</a></li>
                    <li><a href="{{ route('public.gallery') }}">Galeri</a></li>
                    <li><a href="{{ route('public.achievements') }}">Prestasi</a></li>
                    <li><a href="{{ route('public.aspiration') }}">Aspirasi</a></li>
                </ul>
            </div>

            <div class="col-12 col-lg-4">
                <h6 class="footer-title mb-3">Kontak</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    @if (!empty($site['site_address']))
                        <li><i class="bi bi-geo-alt me-2 text-info"></i>{{ $site['site_address'] }}</li>
                    @endif
                    @if (!empty($site['site_email']))
                        <li><i class="bi bi-envelope me-2 text-info"></i><a href="mailto:{{ $site['site_email'] }}">{{ $site['site_email'] }}</a></li>
                    @endif
                    @if (!empty($site['site_phone']))
                        <li><i class="bi bi-telephone me-2 text-info"></i><a href="tel:{{ $site['site_phone'] }}">{{ $site['site_phone'] }}</a></li>
                    @endif
                </ul>
                <a href="{{ route('public.contact') }}" class="btn btn-sm btn-outline-light rounded-pill mt-3 px-3">Hubungi Kami</a>
            </div>
        </div>
    </div>

    <div class="border-top border-light border-opacity-10 py-3">
        <div class="container d-flex flex-wrap justify-content-between gap-2 small">
            <span>&copy; {{ date('Y') }} {{ $site['site_name'] ?? 'HMIF' }}. {{ $site['footer_copyright'] ?? 'Seluruh hak cipta dilindungi.' }}</span>
            <span>
                <a href="{{ route('login') }}">Portal Pengurus</a>
            </span>
        </div>
    </div>
</footer>
