@extends('layouts.admin')

@section('title', 'Peserta ' . $event->title)
@section('page_title', 'Kegiatan')

@section('content')
    <x-admin.header title="Daftar Peserta" :subtitle="$event->title" back="{{ route('admin.events.show', $event) }}">
        @slot('actions')
            <a href="{{ route('admin.events.attendance', $event) }}" class="btn btn-sm btn-primary"><i class="bi bi-qr-code-scan me-1"></i>Absensi</a>
        @endslot
    </x-admin.header>

    @if ($isFull)
        <div class="alert alert-warning py-2 small"><i class="bi bi-exclamation-triangle me-1"></i>Pendaftar sudah mencapai batas kapasitas kegiatan.</div>
    @endif

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-6"><x-form.input name="q" label="Cari peserta" :value="request('q')" placeholder="Nama, kode, atau email" col="mb-0" /></div>
            <div class="col-6 col-md-4"><x-form.select name="status" label="Status" :options="$regStatuses" :selected="request('status')" placeholder="Semua" col="mb-0" data-auto-submit /></div>
            <div class="col-6 col-md-2"><button class="btn btn-sm btn-primary w-100"><i class="bi bi-search me-1"></i>Terapkan</button></div>
        </form>
    </x-admin.card>

    <x-admin.card title="{{ $registrations->total() }} peserta" bodyClass="p-0">
        @if ($registrations->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Peserta</th><th>Kode</th><th>Kontak</th><th>Anggota</th><th style="min-width:200px">Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($registrations as $registration)
                            <tr>
                                <td class="fw-semibold small">{{ $registration->name }}</td>
                                <td><code class="small">{{ $registration->code }}</code></td>
                                <td class="small">{{ $registration->email }}<br><span class="text-muted">{{ $registration->phone ?: '' }} {{ $registration->nim ? '· NIM ' . $registration->nim : '' }}</span></td>
                                <td class="small">{{ $registration->member?->full_name ?? 'Umum' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.events.participants.update', [$event, $registration]) }}" class="d-flex gap-2 align-items-center">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="form-select form-select-sm" style="max-width:150px" data-auto-submit>
                                            @foreach ($regStatuses as $value => $label)
                                                <option value="{{ $value }}" @selected($registration->status === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <x-status-badge :status="$registration->status" />
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $registrations->links() }}</div>
        @else
            <x-admin.empty icon="bi-people" title="Belum ada pendaftar" text="Peserta muncul setelah pendaftaran publik/anggota masuk." />
        @endif
    </x-admin.card>
@endsection
