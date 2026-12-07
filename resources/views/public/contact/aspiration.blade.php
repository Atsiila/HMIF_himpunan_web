@extends('layouts.public')

@section('title', 'Sampaikan Aspirasi — ' . ($site['site_short_name'] ?? 'HMIF'))

@section('content')
    <x-public.page-hero eyebrow="Suara Anggota" title="Aspirasi, Kritik &amp; Saran"
        text="Keluhan dan ide Anda dibaca oleh pengurus. Anda boleh mengirim tanpa menyertakan identitas."
        :crumbs="['Beranda' => route('public.home'), 'Aspirasi' => '#']" />

    <section class="section">
        <div class="container">
            <div class="row g-4 justify-content-center">
                <div class="col-lg-7">
                    <div class="hmif-card p-4 p-lg-5 gs_reveal">
                        <form method="POST" action="{{ route('public.aspiration.store') }}" class="row g-3">
                            @csrf
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="category">Jenis Sambutan <span class="text-danger">*</span></label>
                                <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
                                    @foreach (['aspirasi' => 'Aspirasi', 'kritik' => 'Kritik', 'saran' => 'Saran', 'pengaduan' => 'Pengaduan'] as $key => $label)
                                        <option value="{{ $key }}" @selected(old('category') === $label ? $key : old('category') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="department_id">Bidang Terkait</label>
                                <select id="department_id" name="department_id" class="form-select @error('department_id') is-invalid @enderror">
                                    <option value="">Umum / tidak spesifik</option>
                                    @foreach ($departments as $department)
                                        <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>{{ $department->name }}</option>
                                    @endforeach
                                </select>
                                @error('department_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="title">Judul <span class="text-danger">*</span></label>
                                <input type="text" id="title" name="title" value="{{ old('title') }}" maxlength="150" required
                                       class="form-control @error('title') is-invalid @enderror" placeholder="Ringkasan singkat, mis. Jadwal rapat internal terlalu padat">
                                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="content">Isi <span class="text-danger">*</span></label>
                                <textarea id="content" name="content" rows="7" minlength="20" maxlength="3000" required
                                          class="form-control @error('content') is-invalid @enderror"
                                          placeholder="Jelaskan situasi, harapan, dan masukan Anda. Minimal 20 karakter.">{{ old('content') }}</textarea>
                                @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="is_anonymous" name="is_anonymous" value="1"
                                           @checked(old('is_anonymous', '0') === '1')>
                                    <label class="form-check-label small fw-semibold" for="is_anonymous">Kirim secara anonim</label>
                                </div>
                                <div class="small text-secondary">Jika aktif, nama, email, dan alamat IP Anda <strong>tidak disimpan</strong> sama sekali.</div>
                            </div>

                            <div class="col-12" data-identity-fields>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold" for="name">Nama</label>
                                        <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="120"
                                               class="form-control @error('name') is-invalid @enderror">
                                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold" for="email">Email</label>
                                        <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="150"
                                               class="form-control @error('email') is-invalid @enderror">
                                        <div class="form-text">Opsional bila Anda ingin kami membalas.</div>
                                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 position-absolute opacity-0" style="left:-9999px" aria-hidden="true">
                                <label for="website">Jangan isi kolom ini</label>
                                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-lg rounded-pill px-4">
                                    <i class="bi bi-send me-1"></i> Kirim Aspirasi
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="hmif-card p-4 gs_reveal mb-4">
                        <h2 class="display-font h6 mb-3"><i class="bi bi-shield-lock text-primary me-1"></i> Perlindungan Pelapor</h2>
                        <ul class="small text-secondary mb-0 ps-3">
                            <li class="mb-2">Mode anonim menghapus nama, email, dan IP sebelum data disimpan.</li>
                            <li class="mb-2">Hanya pengurus dengan hak akses Aspirasi yang dapat membaca isi sambutan.</li>
                            <li class="mb-2">Setiap balasan tercatat di riwayat beserta nama penanggung jawabnya.</li>
                            <li>Saran Anda tidak dipublikasikan di website tanpa persetujuan.</li>
                        </ul>
                    </div>
                    <div class="hmif-card p-4 gs_reveal">
                        <h2 class="display-font h6 mb-2">Butuh respons cepat?</h2>
                        <p class="small text-secondary mb-3">Untuk urusan administratif (surat, legalisir, keuangan), gunakan jalur sekretariat lewat
                            <a href="{{ route('public.contact') }}">halaman Kontak</a>.</p>
                        <a href="{{ route('public.contact') }}" class="btn btn-outline-primary btn-sm rounded-pill">Formulir Kontak</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        const switchInput = document.getElementById('is_anonymous');
        const fields = document.querySelector('[data-identity-fields]');
        if (!switchInput || !fields) return;

        const sync = () => {
            const anon = switchInput.checked;
            fields.classList.toggle('d-none', anon);
            fields.querySelectorAll('input').forEach((input) => { input.disabled = anon; });
        };

        switchInput.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
