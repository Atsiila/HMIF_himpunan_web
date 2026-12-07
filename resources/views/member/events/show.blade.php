@extends('layouts.member')

@section('title', $event->title)
@section('page_title', 'Detail Kegiatan')

@section('content')
    <x-admin.header :title="$event->title" :subtitle="'Dilaksanakan '.$event->start_at->format('d F Y H:i')"
        :back="route('member.events')" />

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <x-admin.card title="Tentang Kegiatan">
                @if ($event->cover)
                    <img src="{{ asset('storage/'.$event->cover) }}" alt="{{ $event->title }}" class="img-fluid rounded mb-3">
                @endif

                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-status-badge :status="$event->status" />
                    <span class="badge badge-soft-{{ $event->registration_open ? 'success' : 'secondary' }}">
                        {{ $event->registration_open ? 'Pendaftaran dibuka' : 'Pendaftaran ditutup' }}
                    </span>
                    @if ($event->capacity)
                        <span class="badge badge-soft-info">Kuota {{ $event->capacity }} peserta</span>
                    @endif
                </div>

                <p class="mb-0" style="white-space: pre-line;">{{ $event->description }}</p>

                <hr>

                <div class="row g-3 small">
                    <div class="col-6 col-md-3">
                        <div class="text-secondary">Mulai</div>
                        <div class="fw-semibold">{{ $event->start_at->format('d/m/Y H:i') }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-secondary">Selesai</div>
                        <div class="fw-semibold">{{ $event->end_at?->format('d/m/Y H:i') ?? '—' }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-secondary">Lokasi</div>
                        <div class="fw-semibold">{{ $event->location ?? 'Belum ditentukan' }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-secondary">Batas daftar</div>
                        <div class="fw-semibold">{{ $event->registration_deadline?->format('d/m/Y H:i') ?? '—' }}</div>
                    </div>
                </div>
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-5">
            @if ($registration)
                <x-admin.card title="Pendaftaran Saya">
                    <ul class="list-unstyled small mb-3">
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-secondary">Status</span><x-status-badge :status="$registration->status" />
                        </li>
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-secondary">Kode peserta</span><span class="fw-bold"><code>{{ $registration->code }}</code></span>
                        </li>
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-secondary">Terdaftar</span><span>{{ $registration->created_at->format('d/m/Y H:i') }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-1">
                            <span class="text-secondary">Email</span><span>{{ $registration->email }}</span>
                        </li>
                    </ul>

                    <p class="small text-secondary">
                        Tunjukkan kode ini saat pendaftaran ulang (check-in) di lokasi kegiatan.
                    </p>

                    @if (! in_array($registration->status, ['attended', 'canceled'], true) && $event->start_at->startOfDay()->isFuture())
                        <form method="POST" action="{{ route('member.events.cancel', $event->slug) }}"
                            onsubmit="return confirm('Batalkan pendaftaran kegiatan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                                <i class="bi bi-x-circle me-1"></i>Batalkan Pendaftaran
                            </button>
                            <p class="small text-secondary mt-2 mb-0">Pembatalan hanya tersedia sebelum hari-H.</p>
                        </form>
                    @else
                        <div class="alert alert-light border small mb-0">
                            Pembatalan tidak tersedia lagi — kegiatan sudah pada hari-H, sedang berlangsung, atau pendaftaran Anda
                            sudah selesai/dibatalkan.
                        </div>
                    @endif
                </x-admin.card>
            @else
                <x-admin.card title="Formulir Pendaftaran">
                    @if ($canRegister)
                        <form method="POST" action="{{ route('member.events.register', $event->slug) }}" novalidate>
                            @csrf

                            <x-form.input name="name" label="Nama Peserta" required
                                :value="$member->full_name" />

                            <x-form.input name="email" label="Email" type="email" required
                                :value="$member->email ?? auth()->user()->email" />

                            <x-form.input name="phone" label="Nomor WhatsApp" :value="$member->phone"
                                hint="Opsional, dipakai bila panitia perlu menghubungi Anda." />

                            <x-form.textarea name="notes" label="Catatan (opsional)" rows="3"
                                placeholder="Contoh: membawa laptop sendiri, alergi makanan tertentu" />

                            @if ($seatsLeft !== null)
                                <div class="alert alert-light border small">
                                    Sisa kursi: <strong>{{ $seatsLeft }}</strong> dari {{ $event->capacity }}.
                                </div>
                            @endif

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check2-circle me-1"></i>Daftar Kegiatan
                            </button>
                        </form>
                    @else
                        <x-admin.empty icon="bi-lock" title="Pendaftaran tidak tersedia"
                            text="Kegiatan ini belum/sudah tidak membuka pendaftaran: kuota penuh, batas waktu lewat, atau acara sudah berlangsung." />
                    @endif
                </x-admin.card>
            @endif

            <x-admin.card title="Status Pendaftaran">
                <div class="d-flex justify-content-between align-items-center small">
                    <span class="text-secondary">Terdaftar (aktif)</span>
                    <span class="fw-bold">{{ $taken }} {{ $event->capacity ? '/ '.$event->capacity : '' }} peserta</span>
                </div>
                <div class="progress mt-2" style="height:8px;" role="progressbar" aria-label="Kepenuhan kuota"
                    @if ($event->capacity)
                        aria-valuenow="{{ $taken }}" aria-valuemin="0" aria-valuemax="{{ $event->capacity }}"
                    @endif
                >
                    @php $percent = $event->capacity ? min(100, (int) round($taken / max(1, (int) $event->capacity) * 100)) : 0; @endphp
                    <div class="progress-bar" style="width: {{ $percent }}%"></div>
                </div>
            </x-admin.card>
        </div>
    </div>
@endsection
