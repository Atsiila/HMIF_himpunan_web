@extends('layouts.admin')

@section('title', 'QR Absensi ' . $event->title)
@section('page_title', 'Kegiatan')

@section('content')
    <style>
        .qr-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 1rem; }
        .qr-cell { border: 1px solid #e6ebf5; border-radius: .6rem; padding: .75rem; text-align: center; break-inside: avoid; }
        .qr-cell svg { width: 140px; height: 140px; }
        @media print {
            .admin-sidebar, .admin-topbar, .sidebar-backdrop, .no-print { display: none !important; }
            .admin-main, .admin-shell { display: block !important; }
            .admin-content { padding: 0 !important; }
            .qr-cell { border-color: #ccc; }
        }
    </style>

    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <div>
            <a href="{{ route('admin.events.show', $event) }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali</a>
            <h1 class="h4 mb-0">QR Absensi — {{ $event->title }}</h1>
        </div>
        <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button>
    </div>

    {{-- QR kegiatan (identitas poster) --}}
    <div class="admin-card mb-4">
        <div class="admin-card-body d-flex align-items-center gap-3">
            <div style="width:220px;height:220px">{!! $eventQr !!}</div>
            <div>
                <h2 class="h5">{{ $event->title }}</h2>
                <p class="small text-muted mb-1">{{ $event->start_at->translatedFormat('d F Y H:i') }} · {{ $event->location }}</p>
                <p class="small mb-0">QR utama kegiatan (identitas). QR peserta di bawah dipakai untuk check-in per orang.</p>
            </div>
        </div>
    </div>

    @if ($registrations->count())
        <div class="qr-grid">
            @foreach ($registrations as $registration)
                <div class="qr-cell">
                    {!! $registration->qr_svg !!}
                    <div class="fw-semibold small mt-1">{{ $registration->name }}</div>
                    <div class="text-muted" style="font-size:.72rem">{{ $registration->code }}</div>
                    @if ($registration->nim)<div class="text-muted" style="font-size:.72rem">NIM {{ $registration->nim }}</div>@endif
                </div>
            @endforeach
        </div>
    @else
        <x-admin.empty icon="bi-people" title="Belum ada peserta terdaftar" text="QR peserta akan muncul setelah ada pendaftar (status menunggu/terkonfirmasi)." />
    @endif
@endsection
