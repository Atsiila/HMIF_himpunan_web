@extends('layouts.admin')

@section('title', 'Periode Kepengurusan')
@section('page_title', 'Periode')

@section('content')
    <x-admin.header title="Periode Kepengurusan"
        subtitle="Satu periode berstatus aktif. Data periode lama tidak dihapus, hanya dipindahkan ke arsip.">
        @slot('actions')
            @permission('management.manage')
                <a href="{{ route('admin.periods.create') }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-calendar-plus"></i> Buat Periode
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Total periode" :value="$totals['total']" icon="bi-calendar-range" tone="primary"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Aktif" :value="$totals['active']" icon="bi-patch-check-fill" tone="success"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Arsip" :value="$totals['archived']" icon="bi-archive-fill" tone="info"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Draft" :value="$totals['draft']" icon="bi-pencil-square" tone="warning"/>
        </div>
    </div>

    <x-admin.card title="Filter" bodyClass="admin-card-body">
        <form method="GET" action="{{ route('admin.periods.index') }}" class="row g-2 align-items-end">
            <x-form.input name="q" label="Cari nama / kode periode" col="col-12 col-md-6"
                          placeholder="Contoh: Kepengurusan 2026/2027" :value="request('q')"/>

            <div class="col-6 col-md-3">
                <label for="status" class="form-label small fw-semibold">Status</label>
                <select name="status" id="status" class="form-select form-select-sm" data-auto-submit>
                    <option value="">Semua status</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="archived" @selected(request('status') === 'archived')>Arsip</option>
                </select>
            </div>

            <div class="col-6 col-md-3 d-flex gap-2">
                <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-search"></i> Terapkan</button>
                <a href="{{ route('admin.periods.index') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Daftar Periode" :actions="$periods->total() . ' periode'" bodyClass="p-0">
        @if ($periods->isEmpty())
            <x-admin.empty icon="bi-calendar-x" title="Belum ada periode"
                           text="Buat periode pertama agar struktur kepengurusan dapat disusun.">
                @permission('management.manage')
                    <a href="{{ route('admin.periods.create') }}" class="btn btn-sm btn-primary">Buat Periode</a>
                @endpermission
            </x-admin.empty>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr class="small text-uppercase text-secondary">
                        <th>Periode</th>
                        <th class="d-none d-md-table-cell">Rentang</th>
                        <th class="d-none d-lg-table-cell">Struktur</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($periods as $period)
                        <tr>
                            <td>
                                <a href="{{ route('admin.periods.show', $period) }}" class="fw-semibold small text-decoration-none">
                                    {{ $period->name }}
                                </a>
                                <div class="text-secondary" style="font-size:.75rem">{{ $period->code }}</div>
                            </td>
                            <td class="small d-none d-md-table-cell">
                                {{ $period->year_start }}–{{ $period->year_end }}
                                <div class="text-secondary" style="font-size:.72rem">
                                    {{ $period->start_date?->translatedFormat('d M Y') ?? '—' }}
                                    s/d
                                    {{ $period->end_date?->translatedFormat('d M Y') ?? '—' }}
                                </div>
                            </td>
                            <td class="small d-none d-lg-table-cell">
                                <span class="d-block">{{ $period->departments_count }} departemen</span>
                                <span class="d-block">{{ $period->positions_count }} jabatan · {{ $period->assignments_count }} penugasan</span>
                                <span class="d-block text-secondary">{{ $period->programs_count }} program kerja</span>
                            </td>
                            <td><x-status-badge :status="$period->status"/></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.periods.show', $period) }}" class="btn btn-sm btn-light" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @permission('management.manage')
                                    <a href="{{ route('admin.periods.edit', $period) }}" class="btn btn-sm btn-light" title="Ubah">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    @if ($period->status !== 'active')
                                        <form method="POST" action="{{ route('admin.periods.activate', $period) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-sm btn-outline-success" title="Jadikan aktif">
                                                <i class="bi bi-play-circle"></i>
                                            </button>
                                        </form>
                                    @endif

                                    @if ($period->status === 'draft')
                                        <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus draft"
                                                data-delete-url="{{ route('admin.periods.destroy', $period) }}"
                                                data-delete-name="periode {{ $period->name }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                @endpermission
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="admin-card-body">{{ $periods->links() }}</div>
        @endif
    </x-admin.card>
@endsection
