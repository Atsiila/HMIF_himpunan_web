@extends('layouts.member')

@section('title', 'Kegiatan')
@section('page_title', 'Kegiatan &amp; Pendaftaran')

@section('content')
    <x-admin.header title="Kegiatan Terbuka"
        subtitle="Kegiatan yang pendaftarannya sedang dibuka untuk anggota. Kuota dan batas waktu dihormati otomatis." />

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('member.events') }}" class="btn btn-sm {{ request('filter') ? 'btn-outline-secondary' : 'btn-primary' }}">Semua</a>
        <a href="{{ route('member.events', ['filter' => 'upcoming']) }}"
            class="btn btn-sm {{ request('filter') === 'upcoming' ? 'btn-primary' : 'btn-outline-secondary' }}">Akan datang</a>
    </div>

    @if ($events->isEmpty())
        <x-admin.card>
            <x-admin.empty icon="bi-calendar-event" title="Belum ada pendaftaran dibuka"
                text="Cek lagi nanti — kegiatan baru akan muncul di sini saat panitia membuka pendaftaran." />
        </x-admin.card>
    @else
        <div class="row g-4">
            @foreach ($events as $event)
                @php
                    $registration = $mine->get($event->getKey());
                    $takenSeat = (int) ($filled[$event->getKey()] ?? 0);
                    $left = $event->capacity === null ? null : max(0, (int) $event->capacity - $takenSeat);
                @endphp
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="admin-card h-100">
                        @if ($event->cover)
                            <img src="{{ asset('storage/'.$event->cover) }}" alt="" class="w-100" style="height:150px;object-fit:cover;">
                        @else
                            <div class="d-flex align-items-center justify-content-center bg-light" style="height:110px;">
                                <i class="bi bi-calendar-event fs-2 text-secondary"></i>
                            </div>
                        @endif
                        <div class="admin-card-body">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h2 class="h6 mb-0">{{ $event->title }}</h2>
                                <x-status-badge :status="$event->status" />
                            </div>

                            <div class="small text-secondary mb-1">
                                <i class="bi bi-clock me-1"></i>{{ $event->start_at->format('d F Y H:i') }}
                            </div>
                            <div class="small text-secondary mb-2">
                                <i class="bi bi-geo-alt me-1"></i>{{ $event->location ?? 'Lokasi belum ditentukan' }}
                            </div>
                            <p class="small">{{ Str::limit($event->description, 90) }}</p>

                            <div class="d-flex flex-wrap gap-1 mb-3">
                                @if ($event->capacity)
                                    <span class="badge badge-soft-{{ $left && $left > 0 ? 'success' : 'danger' }}">
                                        {{ $left > 0 ? 'Sisa kursi '.$left : 'Kuota penuh' }}
                                    </span>
                                @endif
                                @if ($event->registration_deadline)
                                    <span class="badge badge-soft-warning">Batas {{ $event->registration_deadline->format('d/m/Y') }}</span>
                                @endif
                                @if ($registration)
                                    <span class="badge badge-soft-primary">Sudah daftar</span>
                                    <x-status-badge :status="$registration->status" />
                                @endif
                            </div>

                            <a href="{{ route('member.events.show', $event->slug) }}" class="btn btn-sm btn-primary w-100">
                                {{ $registration ? 'Lihat &amp; kelola pendaftaran' : 'Detail &amp; daftar' }}
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-3">{{ $events->links() }}</div>
    @endif
@endsection
