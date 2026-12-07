@extends('layouts.public')

@section('title', $event->title . ' — ' . ($site['site_short_name'] ?? 'HMIF'))
@section('meta_description', Str::limit(strip_tags((string) $event->description), 150))

@section('content')
    <x-public.page-hero :eyebrow="$event->status_label" :title="e($event->title)"
        :text="Str::limit(strip_tags((string) $event->description), 140)"
        :crumbs="['Beranda' => route('public.home'), 'Kegiatan' => route('public.events'), $event->title => '#']" />

    <section class="section pt-0">
        <div class="container">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-8">
                    @if ($event->cover)
                        <div class="img-zoom-wrap mb-4 gs_img_reveal ratio ratio-21x9">
                            <img src="{{ $event->cover_url }}" alt="{{ $event->title }}" class="object-fit-cover" loading="lazy">
                        </div>
                    @endif

                    <div class="hmif-card p-4 p-lg-5 gs_reveal">
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <span class="badge rounded-pill text-bg-primary">{{ $event->status_label }}</span>
                            @if ($event->department)
                                <a href="{{ route('public.departments.show', $event->department->slug) }}" class="badge rounded-pill text-decoration-none text-bg-light border">{{ $event->department->name }}</a>
                            @endif
                            @if ($event->program)
                                <a href="{{ route('public.programs.show', $event->program->slug) }}" class="badge rounded-pill text-decoration-none text-bg-light border">{{ $event->program->name }}</a>
                            @endif
                        </div>

                        <h2 class="display-font h4 mb-3">Tentang Kegiatan</h2>
                        <div class="text-body">{!! nl2br(e((string) $event->description)) !!}</div>

                        @if ($albums->isNotEmpty())
                            <h2 class="display-font h4 mt-5 mb-3">Dokumentasi</h2>
                            <div class="row g-3 gallery-grid">
                                @foreach ($albums as $album)
                                    @foreach ($album->photos as $photo)
                                        <div class="col-6 col-md-4">
                                            <button type="button" class="gallery-item" data-lightbox="{{ $photo->url }}" data-gallery-group="event" data-gallery-tags="{{ $album->category }}" aria-label="{{ $photo->caption ?: $album->title }}">
                                                <img src="{{ $photo->url }}" alt="{{ $photo->caption ?: $album->title }}" loading="lazy">
                                                <span class="gallery-overlay"><span class="small">{{ Str::limit($photo->caption ?: $album->title, 40) }}</span></span>
                                            </button>
                                        </div>
                                    @endforeach
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <aside class="col-lg-4">
                    <div class="hmif-card p-4 gs_reveal" style="position:sticky;top:100px">
                        <h2 class="display-font h5 mb-3">Informasi</h2>
                        <ul class="list-unstyled small mb-0">
                            <li class="d-flex gap-2 mb-3">
                                <i class="bi bi-calendar-event text-primary fs-5"></i>
                                <span>
                                    <strong>{{ $event->start_at->translatedFormat('l, d F Y') }}</strong><br>
                                    <span class="text-secondary">{{ $event->start_at->format('H:i') }}
                                        {{ $event->end_at ? '– ' . $event->end_at->format('H:i') . ' WITA' : ' WIB' }}</span>
                                </span>
                            </li>
                            <li class="d-flex gap-2 mb-3">
                                <i class="bi bi-geo-alt text-primary fs-5"></i>
                                <span>{{ $event->location ?: 'Lokasi menyusul' }}</span>
                            </li>
                            <li class="d-flex gap-2 mb-3">
                                <i class="bi bi-people text-primary fs-5"></i>
                                <span>
                                    {{ $event->capacity ? 'Kuota ' . $event->capacity . ' peserta' : 'Kuota terbuka' }}<br>
                                    <span class="text-secondary">Terdaftar: {{ $event->registrations->count() }}
                                        @if ($seatsLeft !== null)<span class="fw-semibold text-primary">· Sisa {{ $seatsLeft }} tempat</span>@endif
                                    </span>
                                </span>
                            </li>
                            @if ($event->registration_deadline)
                                <li class="d-flex gap-2">
                                    <i class="bi bi-hourglass-split text-primary fs-5"></i>
                                    <span>Penutupan pendaftaran:<br><strong>{{ $event->registration_deadline->translatedFormat('d F Y, H:i') }}</strong></span>
                                </li>
                            @endif
                        </ul>

                        @if ($canRegister)
                            <a href="#daftar" class="btn btn-hero-primary w-100 mt-4 rounded-pill" data-no-transition>
                                <i class="bi bi-pencil-square me-1"></i> Daftar Sekarang
                            </a>
                        @else
                            <div class="alert alert-secondary small mt-4 mb-0">
                                <i class="bi bi-lock me-1"></i> Pendaftaran kegiatan ini sedang ditutup.
                            </div>
                        @endif
                    </div>
                </aside>
            </div>

            @if ($canRegister)
                <div id="daftar" class="hmif-cta mt-5 p-4 p-lg-5 gs_reveal">
                    <div class="row g-4 align-items-center">
                        <div class="col-lg-5">
                            <span class="text-uppercase" style="letter-spacing:.2em;font-size:.72rem;color:var(--hmif-electric-2);font-weight:700">Formulir Pendaftaran</span>
                            <h2 class="display-font fw-bold mt-2 mb-2">{{ $event->title }}</h2>
                            <p class="text-white-50 mb-0 small">Isi data berikut. Kode tiket akan muncul setelah pendaftaran berhasil dan dipakai untuk absensi pada hari-H.</p>
                        </div>
                        <div class="col-lg-7">
                            <form method="POST" action="{{ route('public.events.register', $event->slug) }}" class="row g-3">
                                @csrf
                                <div class="col-md-6">
                                    <label class="form-label small" for="name">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required maxlength="150">
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small" for="email">Email Aktif <span class="text-danger">*</span></label>
                                    <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required maxlength="150">
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small" for="phone">Nomor WhatsApp</label>
                                    <input type="text" name="phone" id="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" maxlength="30" placeholder="0812…">
                                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small" for="nim">NIM (jika mahasiswa)</label>
                                    <input type="text" name="nim" id="nim" value="{{ old('nim') }}" class="form-control @error('nim') is-invalid @enderror" maxlength="30">
                                    @error('nim')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label class="form-label small" for="notes">Catatan / Pertanyaan</label>
                                    <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror" maxlength="500">{{ old('notes') }}</textarea>
                                    @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-light btn-lg rounded-pill px-4 fw-semibold">Kirim Pendaftaran</button>
                                    <span class="small text-white-50 ms-2">Tanpa biaya kecuali disebutkan lain oleh panitia.</span>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            @if ($related->isNotEmpty())
                <div class="mt-5">
                    <x-public.section-head eyebrow="Lihat Juga" title="Kegiatan lainnya" />
                    <div class="row g-4">
                        @foreach ($related as $item)
                            <div class="col-md-6 col-lg-4"><x-public.event-card :event="$item" /></div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
