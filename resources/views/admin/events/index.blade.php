@extends('layouts.admin')

@section('title', 'Kegiatan')
@section('page_title', 'Kegiatan')

@section('content')
    <x-admin.header title="Kegiatan" subtitle="Semua kegiatan organisasi beserta peserta & absensi">
        @slot('actions')
            @permission('events.manage')
                <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Tambah Kegiatan</a>
            @endpermission
        @endslot
    </x-admin.header>

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-5"><x-form.input name="q" label="Cari" :value="request('q')" placeholder="Judul kegiatan" col="mb-0" /></div>
            <div class="col-6 col-md-3"><x-form.select name="status" label="Status" :options="$statuses" :selected="request('status')" placeholder="Semua" col="mb-0" data-auto-submit /></div>
            <div class="col-6 col-md-3"><x-form.select name="department" label="Departemen" :options="$departments->pluck('name', 'id')" :selected="request('department')" placeholder="Semua" col="mb-0" data-auto-submit /></div>
            <div class="col-12 col-md-1 d-flex gap-2"><button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button></div>
            <div class="col-12 col-md-1"><a href="{{ route('admin.events.index') }}" class="btn btn-sm btn-light">Reset</a></div>
        </form>
    </x-admin.card>

    <x-admin.card title="{{ $events->total() }} kegiatan" bodyClass="p-0">
        @if ($events->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kegiatan</th><th>Waktu</th><th>Departemen</th>
                            <th>Status</th><th>Peserta</th><th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($events as $event)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.events.show', $event) }}" class="fw-semibold text-decoration-none text-dark">{{ $event->title }}</a>
                                    @if ($event->registration_open)
                                        <span class="badge badge-soft-success ms-1">Dibuka</span>
                                    @endif
                                    <div class="text-muted small">{{ $event->location ?: '—' }}</div>
                                </td>
                                <td class="small">{{ $event->start_at->translatedFormat('d M Y H:i') }}</td>
                                <td class="small">{{ $event->department?->name ?? '—' }}</td>
                                <td><x-status-badge :status="$event->status" /></td>
                                <td class="small">
                                    {{ $event->attendances_count }}/{{ $event->capacity ?? '∞' }}
                                    <span class="text-muted">(daftar {{ $event->registrations_count }})</span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.events.show', $event) }}" class="btn btn-sm btn-light" title="Detail"><i class="bi bi-eye"></i></a>
                                    @permission('events.attendance')
                                        <a href="{{ route('admin.events.attendance', $event) }}" class="btn btn-sm btn-light" title="Absensi"><i class="bi bi-qr-code-scan"></i></a>
                                    @endpermission
                                    @permission('events.manage')
                                        <a href="{{ route('admin.events.edit', $event) }}" class="btn btn-sm btn-light" title="Ubah"><i class="bi bi-pencil"></i></a>
                                        <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.events.destroy', $event) }}" data-delete-name="{{ $event->title }}"><i class="bi bi-trash"></i></button>
                                    @endpermission
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $events->links() }}</div>
        @else
            <x-admin.empty icon="bi-calendar-event" title="Belum ada kegiatan" text="Tambahkan kegiatan atau ubah filter." />
        @endif
    </x-admin.card>
@endsection
