@extends('layouts.public')

@section('title', 'Kontak — ' . ($site['site_short_name'] ?? 'HMIF'))

@section('content')
    <x-public.page-hero eyebrow="Hubungi Kami" title="Kontak Sekretariat"
        text="Punya pertanyaan, ajakan kerja sama, atau butuh informasi kegiatan? Kirim pesan Anda ke pengurus."
        :crumbs="['Beranda' => route('public.home'), 'Kontak' => '#']" />

    <section class="section">
        <div class="container">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-5">
                    <div class="hmif-card p-4 p-lg-5 gs_reveal h-100">
                        <h2 class="display-font h5 mb-4">Kantor Sekretariat</h2>
                        <ul class="list-unstyled mb-4">
                            <li class="d-flex gap-3 mb-3">
                                <span class="flex-shrink-0 d-grid place-items-center rounded-3 text-white" style="width:42px;height:42px;background:var(--hmif-electric)"><i class="bi bi-geo-alt-fill"></i></span>
                                <span>
                                    <span class="d-block small fw-semibold text-uppercase" style="letter-spacing:.12em;color:var(--hmif-muted)">Alamat</span>
                                    <span class="small">{{ $site['site_address'] ?? 'Alamat belum diisi.' }}</span>
                                </span>
                            </li>
                            <li class="d-flex gap-3 mb-3">
                                <span class="flex-shrink-0 d-grid place-items-center rounded-3 text-white" style="width:42px;height:42px;background:var(--hmif-electric)"><i class="bi bi-envelope-fill"></i></span>
                                <span>
                                    <span class="d-block small fw-semibold text-uppercase" style="letter-spacing:.12em;color:var(--hmif-muted)">Email</span>
                                    <a class="small text-decoration-none" href="mailto:{{ $site['site_email'] ?? '' }}">{{ $site['site_email'] ?? '-' }}</a>
                                </span>
                            </li>
                            <li class="d-flex gap-3 mb-3">
                                <span class="flex-shrink-0 d-grid place-items-center rounded-3 text-white" style="width:42px;height:42px;background:var(--hmif-electric)"><i class="bi bi-telephone-fill"></i></span>
                                <span>
                                    <span class="d-block small fw-semibold text-uppercase" style="letter-spacing:.12em;color:var(--hmif-muted)">Telepon / WhatsApp</span>
                                    <span class="small">{{ $site['site_phone'] ?? '-' }}</span>
                                </span>
                            </li>
                            <li class="d-flex gap-3">
                                <span class="flex-shrink-0 d-grid place-items-center rounded-3 text-white" style="width:42px;height:42px;background:var(--hmif-electric)"><i class="bi bi-clock-fill"></i></span>
                                <span>
                                    <span class="d-block small fw-semibold text-uppercase" style="letter-spacing:.12em;color:var(--hmif-muted)">Jam pelayanan</span>
                                    <span class="small">Senin–Jumat, 10.00–16.00 (jam sekretariat terbuka untuk anggota)</span>
                                </span>
                            </li>
                        </ul>

                        @php
                            $socials = collect([
                                'instagram' => ['site_instagram', 'bi-instagram'],
                                'youtube' => ['site_youtube', 'bi-youtube'],
                                'tiktok' => ['site_tiktok', 'bi-music-note-beamed'],
                                'linkedin' => ['site_linkedin', 'bi-linkedin'],
                                'github' => ['site_github', 'bi-github'],
                            ])->filter(fn ($meta, $label) => ! empty($site[$meta[0]] ?? null));
                        @endphp

                        @if ($socials->isNotEmpty())
                            <hr>
                            <div class="small fw-semibold text-uppercase mb-2" style="letter-spacing:.12em;color:var(--hmif-muted)">Media Sosial</div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($socials as $label => $meta)
                                    <a href="{{ $site[$meta[0]] }}" target="_blank" rel="noopener noreferrer" data-no-transition
                                       class="btn btn-sm btn-outline-primary rounded-pill"><i class="bi {{ $meta[1] }} me-1"></i>{{ ucfirst($label) }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="hmif-card p-4 p-lg-5 gs_reveal">
                        <h2 class="display-font h5 mb-1">Kirim Pesan</h2>
                        <p class="small text-secondary mb-4">Pesan Anda diteruskan ke pengurus yang mengelola konten website. Balasan memakai email yang Anda isi.</p>

                        <form method="POST" action="{{ route('public.contact.store') }}" class="row g-3">
                            @csrf
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="name">Nama <span class="text-danger">*</span></label>
                                <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required maxlength="120">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="email">Email <span class="text-danger">*</span></label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required maxlength="150">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="phone">Nomor WhatsApp</label>
                                <input type="text" id="phone" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" maxlength="30">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="subject">Subjek <span class="text-danger">*</span></label>
                                <input type="text" id="subject" name="subject" value="{{ old('subject') }}" class="form-control @error('subject') is-invalid @enderror" required maxlength="150" placeholder="Mis. Penawaran kerja sama event">
                                @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="message">Isi Pesan <span class="text-danger">*</span></label>
                                <textarea id="message" name="message" rows="6" minlength="20" maxlength="3000" required
                                          class="form-control @error('message') is-invalid @enderror" placeholder="Minimal 20 karakter…">{{ old('message') }}</textarea>
                                @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 position-absolute opacity-0" style="left:-9999px" aria-hidden="true">
                                <label for="website">Jangan isi kolom ini</label>
                                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-lg rounded-pill px-4">
                                    <i class="bi bi-send me-1"></i> Kirim Pesan
                                </button>
                                <span class="small text-secondary ms-2">Dengan mengirim, Anda menyetujui pesan ini dibaca oleh pengurus HMIF.</span>
                            </div>
                        </form>
                    </div>

                    <div class="hmif-card p-4 mt-4 gs_reveal d-flex flex-wrap align-items-center gap-3">
                        <span class="fs-3"><i class="bi bi-chat-quote-fill text-primary"></i></span>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">Ingin menyampaikan aspirasi atau kritik?</div>
                            <div class="small text-secondary">Tersedia pilihan kirim tanpa identitas — nama Anda tidak kami simpan.</div>
                        </div>
                        <a href="{{ route('public.aspiration') }}" class="btn btn-outline-primary rounded-pill">Buka Form Aspirasi</a>
                    </div>
                </div>
            </div>

            @if ($departments->isNotEmpty())
                <div class="mt-5">
                    <x-public.section-head eyebrow="Kontak per Bidang" title="Divisi" center />
                    <div class="row g-4">
                        @foreach ($departments as $department)
                            <div class="col-md-6 col-lg-4"><x-public.department-card :department="$department" /></div>
                        @endforeach
                    </div>
                    <p class="small text-secondary text-center mt-4 mb-0">Kontak spesifik tiap divisi dapat diminta melalui formulir di atas.</p>
                </div>
            @endif
        </div>
    </section>
@endsection
