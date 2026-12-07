@extends('layouts.admin')

@section('title', 'Rapat')
@section('page_title', 'Rapat')

@section('content')
    @php
        // x-status-badge tidak mengenali tone 'secondary' (tidak ada di admin.scss) dan
        // ejaan 'canceled' pada basis data, jadi status dipetakan ke tone yang tersedia.
        $badgeStatus = ['canceled' => ['cancelled', 'Dibatalkan']];
    @endphp
    <x-admin.header title="Rapat Organisasi" subtitle="Agenda, peserta, absensi, dan notulen rapat">
        @slot('actions')
            @permission('meetings.manage')
                <a href="{{ route('admin.meetings.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Jadwalkan Rapat
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-admin.stat label="Total Rapat" :value="$total" icon="bi-people" tone="primary" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Akan Datang" :value="$akanDatang" icon="bi-calendar-event" tone="info" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Selesai" :value="$selesai" icon="bi-check2-circle" tone="success" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Belum Ada Notulen" :value="$tanpaNotulen" icon="bi-journal-x" tone="warning" /></div>
    </div>

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <x-form.input name="q" label="Cari" :value="$filters['q'] ?? ''" placeholder="Judul, lokasi, atau agenda" col="mb-0" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="status" label="Status" :options="$statusOptions" :selected="$filters['status'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="departemen" label="Departemen" :options="$departmentOptions" :selected="$filters['departemen'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="periode" label="Periode" :options="$periodOptions" :selected="$filters['periode'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-3 col-md-2">
                <x-form.input name="dari" label="Dari tanggal" type="date" :value="$filters['dari'] ?? ''" col="mb-0" />
            </div>
            <div class="col-3 col-md-2">
                <x-form.input name="sampai" label="Sampai" type="date" :value="$filters['sampai'] ?? ''" col="mb-0" />
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
                <a href="{{ route('admin.meetings.index') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card :title="$meetings->total() . ' rapat'" bodyClass="p-0">
        @if ($meetings->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Rapat</th>
                            <th>Waktu</th>
                            <th>Tempat</th>
                            <th>Departemen</th>
                            <th>Peserta</th>
                            <th>Notulen</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($meetings as $meeting)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.meetings.show', $meeting) }}" class="fw-semibold text-decoration-none text-dark small">{{ $meeting->title }}</a>
                                    <div class="text-muted" style="font-size:.72rem">{{ Str::limit((string) $meeting->agenda, 60) }}</div>
                                </td>
                                <td class="small text-muted">{{ $meeting->scheduled_at?->translatedFormat('d M Y H:i') }}</td>
                                <td class="small">{{ Str::limit((string) $meeting->location, 22) ?: '—' }}</td>
                                <td class="small">{{ $meeting->department?->name ?? '—' }}</td>
                                <td class="small">{{ $meeting->participants->count() }} orang</td>
                                <td class="small">
                                    @if ($meeting->has_minutes)
                                        <span class="badge badge-soft-success">Ada</span>
                                    @else
                                        <span class="badge bg-secondary">Belum</span>
                                    @endif
                                </td>
                                <td><x-status-badge :status="$badgeStatus[$meeting->status][0] ?? $meeting->status" :label="$badgeStatus[$meeting->status][1] ?? null" /></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.meetings.show', $meeting) }}" class="btn btn-sm btn-light" title="Detail"><i class="bi bi-eye"></i></a>
                                    @permission('meetings.manage')
                                        <a href="{{ route('admin.meetings.edit', $meeting) }}" class="btn btn-sm btn-light" title="Ubah"><i class="bi bi-pencil"></i></a>
                                        <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.meetings.destroy', $meeting) }}" data-delete-name="rapat {{ $meeting->title }}"><i class="bi bi-trash"></i></button>
                                    @endpermission
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $meetings->links() }}</div>
        @else
            <x-admin.empty icon="bi-people" title="Belum ada rapat" text="Jadwalkan rapat pertama agar agenda &amp; daftar peserta dapat dicatat." />
        @endif
    </x-admin.card>
@endsection
