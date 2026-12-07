@extends('layouts.admin')

@section('title', 'Absensi ' . $event->title)
@section('page_title', 'Kegiatan')

@section('content')
    <style>
        .attendance-scan-input { font-size: 1.1rem; min-height: 56px; }
        .btn-scan { min-height: 56px; font-size: 1.05rem; }
        @media (max-width: 575.98px) { .big-touch .btn, .big-touch select { min-height: 48px; } }
    </style>

    <x-admin.header title="Absensi Kegiatan" :subtitle="$event->title" back="{{ route('admin.events.show', $event) }}">
        @slot('actions')
            <a href="{{ route('admin.events.rekap', $event) }}" class="btn btn-sm btn-light"><i class="bi bi-clipboard-data me-1"></i>Rekap</a>
            <a href="{{ route('admin.events.qr', $event) }}" class="btn btn-sm btn-light"><i class="bi bi-qr-code me-1"></i>Cetak QR</a>
        @endslot
    </x-admin.header>

    <div class="row g-3 big-touch">
        <div class="col-12 col-lg-6">
            {{-- Scan QR --}}
            <x-admin.card title="Scan QR Peserta" bodyClass="p-3 p-lg-4">
                <form method="POST" action="{{ route('admin.events.attendance.scan', $event) }}">
                    @csrf
                    <label class="form-label small fw-semibold">Tempel / scan payload QR</label>
                    <input type="text" name="payload" id="scanPayload" class="form-control attendance-scan-input mb-2"
                        placeholder="Tempel kode QR di sini…" autocomplete="off" required>
                    <button class="btn btn-primary btn-scan w-100"><i class="bi bi-qr-code-scan me-1"></i>Catat Kehadiran</button>
                    <div class="form-text small mt-2">Gunakan scanner/keyboard. Payload QR dari kegiatan lain otomatis ditolak.</div>
                </form>
            </x-admin.card>

            {{-- Absensi manual peserta --}}
            <x-admin.card title="Absensi Manual" bodyClass="p-3 p-lg-4">
                <form method="POST" action="{{ route('admin.events.attendance.manual', $event) }}" class="row g-2">
                    @csrf
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Berdasarkan pendaftar</label>
                        <select name="event_registration_id" class="form-select">
                            <option value="">— Pilih peserta —</option>
                            @foreach ($registrations as $registration)
                                <option value="{{ $registration->id }}" @disabled($registration->attendances->isNotEmpty())>
                                    {{ $registration->name }} ({{ $registration->code }}){{ $registration->attendances->isNotEmpty() ? ' — sudah hadir' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Atau pengurus / anggota</label>
                        <select name="member_id" class="form-select">
                            <option value="">— Pilih anggota —</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}">{{ $member->full_name }} ({{ $member->nim }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-success w-100 btn-scan"><i class="bi bi-person-check me-1"></i>Catat Hadir</button>
                    </div>
                </form>
            </x-admin.card>
        </div>

        {{-- Daftar kehadiran --}}
        <div class="col-12 col-lg-6">
            <x-admin.card title="Daftar Kehadiran" :actions="$attendances->count() . ' hadir'">
                @if ($attendances->count())
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Nama</th><th>Metode</th><th>Waktu</th></tr></thead>
                            <tbody>
                                @foreach ($attendances as $attendance)
                                    <tr>
                                        <td class="small">{{ $attendance->registration?->name ?? $attendance->member?->full_name ?? '—' }}</td>
                                        <td><span class="badge badge-soft-{{ $attendance->method === 'qr' ? 'info' : 'warning' }}">{{ strtoupper($attendance->method) }}</span></td>
                                        <td class="small text-muted">{{ $attendance->checked_in_at->format('H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-admin.empty icon="bi-person-x" title="Belum ada kehadiran" text="Scan QR atau catat manual untuk mengisi daftar." />
                @endif
            </x-admin.card>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Fokus otomatis ke field scan agar siap dipakai di HP / scanner.
    const scanInput = document.getElementById('scanPayload');
    if (scanInput) {
        scanInput.focus();
        // Scanner barcode sering mengirim Enter di akhir payload → submit otomatis.
        scanInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); e.target.form.requestSubmit(); }
        });
    }
</script>
@endpush
