@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
<div class="auth-page">
    <div class="auth-side">
        <div style="position:relative;z-index:2;max-width:520px;">
            <img src="{{ setting_url('site_logo', asset('images/logo-placeholder.svg')) }}" alt="" width="64" height="64" class="mb-4">
            <h1 class="display-font fw-bold mb-3">{{ setting('site_name', 'HMIF') }}</h1>
            <p class="fs-5 opacity-75 mb-4">{{ setting('site_tagline', 'Himpunan Mahasiswa Teknik Informatika') }}</p>
            <ul class="list-unstyled d-grid gap-3 opacity-90 small">
                <li><i class="bi bi-check-circle-fill me-2 text-info"></i>Kelola anggota, kepengurusan, dan program kerja dalam satu tempat.</li>
                <li><i class="bi bi-check-circle-fill me-2 text-info"></i>Administrasi surat, keuangan, inventaris, dan laporan otomatis.</li>
                <li><i class="bi bi-check-circle-fill me-2 text-info"></i>Akses menyesuaikan role dan permission Anda.</li>
            </ul>
        </div>
        <div class="hero-shape s1" style="position:absolute;width:300px;height:300px;top:-70px;right:-60px;"></div>
        <div class="hero-shape s2" style="position:absolute;width:220px;height:220px;bottom:-50px;left:-40px;"></div>
    </div>

    <div class="auth-panel">
        <div class="auth-card">
            <a href="{{ route('public.home') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none mb-4 small text-muted">
                <i class="bi bi-arrow-left"></i> Kembali ke website
            </a>

            <h2 class="display-font fw-bold mb-1">Masuk</h2>
            <p class="text-muted small mb-4">HMIF Management System — khusus pengurus dan anggota.</p>

            <form method="POST" action="{{ route('login.store') }}" class="d-grid gap-3">
                @csrf
                <div>
                    <label class="form-label small fw-semibold" for="email">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                           class="form-control form-control-lg @error('email') is-invalid @enderror" placeholder="nama@hmif.universitas.ac.id">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label class="form-label small fw-semibold" for="password">Password</label>
                    <div class="input-group input-group-lg">
                        <input type="password" name="password" id="password" required
                               class="form-control @error('password') is-invalid @enderror" placeholder="••••••••">
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label small" for="remember">Ingat saya</label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg rounded-3 fw-bold">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                </button>
            </form>

            <p class="text-muted small mt-4 mb-0">
                Belum punya akses? Hubungi Sekretaris atau Super Admin HMIF untuk pembuatan akun.
            </p>
        </div>
    </div>
</div>

<script>
    document.getElementById('togglePassword')?.addEventListener('click', function () {
        const input = document.getElementById('password');
        const showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        this.querySelector('i').className = showing ? 'bi bi-eye' : 'bi bi-eye-slash';
    });
</script>
@endsection
