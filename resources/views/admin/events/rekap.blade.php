@extends('layouts.admin')

@section('title', 'Rekap ' . $event->title)
@section('page_title', 'Kegiatan')

@section('content')
    <style>
        @media print {
            .admin-sidebar, .admin-topbar, .sidebar-backdrop, .no-print { display: none !important; }
            .admin-main, .admin-shell { display: block !important; }
            .admin-content { padding: 0 !important; }
            .table thead { display: table-header-group; }
        }
    </style>

    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <div>
            <a href="{{ route('admin.events.show', $event) }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali</a>
            <h1 class="h4 mb-0">Rekapitulasi Kegiatan</h1>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.events.attendance', $event) }}" class="btn btn-sm btn-light"><i class="bi bi-qr-code-scan me-1"></i>Absensi</a>
            <button class="btn btn-sm btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button>
        </div>
    </div>

    <div class="admin-card mb-4">
        <div class="admin-card-body">
            <h2 class="h5 mb-1">{{ $event->title }}</h2>
            <p class="small text-muted mb-3">{{ $event->start_at->translatedFormat('d F Y H:i') }} · {{ $event->location ?: '—' }}</p>
            <div class="row text-center g-2">
                <div class="col-3"><div class="stat-tile p-3 flex-column"><div class="tile-value">{{ $summary['total_pendaftar'] }}</div><div class="tile-label">Pendaftar</div></div></div>
                <div class="col-3"><div class="stat-tile p-3 flex-column"><div class="tile-value">{{ $summary['terkonfirmasi'] }}</div><div class="tile-label">Terkonfirmasi</div></div></div>
                <div class="col-3"><div class="stat-tile p-3 flex-column"><div class="tile-value text-success">{{ $summary['hadir'] }}</div><div class="tile-label">Hadir</div></div></div>
                <div class="col-3"><div class="stat-tile p-3 flex-column"><div class="tile-value text-danger">{{ $summary['tidak_hadir'] }}</div><div class="tile-label">Tidak Hadir</div></div></div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <x-admin.card title="Daftar Kehadiran" :actions="$attendances->count()" bodyClass="p-0">
                @if ($attendances->count())
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>No</th><th>Nama</th><th>Metode</th><th>Waktu</th></tr></thead>
                            <tbody>
                                @foreach ($attendances as $index => $attendance)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $attendance->registration?->name ?? $attendance->member?->full_name ?? '—' }}</td>
                                        <td><span class="badge badge-soft-{{ $attendance->method === 'qr' ? 'info' : 'warning' }}">{{ strtoupper($attendance->method) }}</span></td>
                                        <td class="small text-muted">{{ $attendance->checked_in_at->format('d/m H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-admin.empty icon="bi-clipboard-x" title="Belum ada data kehadiran" />
                @endif
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-6">
            <x-admin.card title="Semua Pendaftar" :actions="$registrations->count()" bodyClass="p-0">
                @if ($registrations->count())
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Nama</th><th>Kode</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach ($registrations as $registration)
                                    <tr>
                                        <td>{{ $registration->name }}</td>
                                        <td><code class="small">{{ $registration->code }}</code></td>
                                        <td><x-status-badge :status="$registration->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-admin.empty icon="bi-people" title="Belum ada pendaftar" />
                @endif
            </x-admin.card>
        </div>
    </div>
@endsection
