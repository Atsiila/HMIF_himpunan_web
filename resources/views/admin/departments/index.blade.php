@extends('layouts.admin')

@section('title', 'Divisi')
@section('page_title', 'Divisi')

@section('content')
    <x-admin.header
        :title="'Divisi' . ($period ? ' — ' . $period->name : '')"
        subtitle="Struktur kerja periode aktif. Divisi periode lama tersimpan pada arsip periode masing-masing.">
        @slot('actions')
            @permission('departments.manage')
                @if ($period)
                    <a href="{{ route('admin.departments.create') }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-diagram-2-add"></i> Tambah Divisi
                    </a>
                @endif
            @endpermission
        @endslot
    </x-admin.header>

    @if ($period)
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <x-admin.stat label="Divisi" :value="$totals['departments']" icon="bi-diagram-3-fill" tone="primary"/>
            </div>
            <div class="col-6 col-lg-3">
                <x-admin.stat label="Sub-Divisi" :value="$totals['divisions']" icon="bi-nested" tone="info"/>
            </div>
            <div class="col-6 col-lg-3">
                <x-admin.stat label="Jabatan" :value="$totals['positions']" icon="bi-briefcase-fill" tone="navy"/>
            </div>
            <div class="col-6 col-lg-3">
                <x-admin.stat label="Pengurus aktif" :value="$totals['members']" icon="bi-people-fill" tone="success"/>
            </div>
        </div>

        <x-admin.card title="Filter" bodyClass="admin-card-body">
            <form method="GET" action="{{ route('admin.departments.index') }}" class="row g-2 align-items-end">
                <x-form.input name="q" label="Cari nama / kode divisi" col="col-12 col-md-8"
                              placeholder="Contoh: Hubungan Masyarakat" :value="request('q')"/>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-search"></i> Cari</button>
                    <a href="{{ route('admin.departments.index') }}" class="btn btn-sm btn-light">Reset</a>
                </div>
            </form>
        </x-admin.card>

        @if ($departments->isEmpty())
            <x-admin.card title="Daftar Divisi" bodyClass="admin-card-body">
                <x-admin.empty icon="bi-diagram-3" title="Belum ada divisi"
                               text="Buat divisi pertama untuk periode ini, lalu tambahkan jabatan dan pengurusnya.">
                    @permission('departments.manage')
                        <a href="{{ route('admin.departments.create') }}" class="btn btn-sm btn-primary">Tambah Divisi</a>
                    @endpermission
                </x-admin.empty>
            </x-admin.card>
        @else
            <div class="row g-3">
                @foreach ($departments as $department)
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="admin-card h-100">
                            <div class="admin-card-header">
                                <span>{{ $department->code }}</span>
                                @if (! $department->is_published)
                                    <span class="badge badge-soft-secondary">Draf</span>
                                @endif
                            </div>
                            <div class="admin-card-body d-flex flex-column">
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <img src="{{ $department->logo ? asset('storage/' . $department->logo) : asset('images/logo-placeholder.svg') }}"
                                         alt="Logo {{ $department->name }}" width="46" height="46"
                                         class="rounded border bg-white p-1" loading="lazy">
                                    <div class="lh-sm">
                                        <a href="{{ route('admin.departments.show', $department) }}"
                                           class="fw-semibold text-decoration-none">{{ $department->name }}</a>
                                        <div class="small text-secondary">{{ $department->slug }}</div>
                                    </div>
                                </div>

                                <p class="small text-secondary flex-grow-1">
                                    {{ Str::limit($department->description ?: 'Belum ada deskripsi divisi.', 120) }}
                                </p>

                                <div class="d-flex flex-wrap gap-2 small mb-3">
                                    @if ($department->divisions_count > 0)
                                        <span class="badge badge-soft-primary">{{ $department->divisions_count }} sub-divisi</span>
                                    @endif
                                    <span class="badge badge-soft-info">{{ $department->positions_count }} jabatan</span>
                                    <span class="badge badge-soft-success">{{ $department->member_count }} anggota</span>
                                </div>

                                <div class="small text-secondary mb-2">
                                    Kepala Divisi: <strong>{{ $department->head?->full_name ?? 'belum ditunjuk' }}</strong>
                                </div>

                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ route('admin.departments.show', $department) }}" class="btn btn-sm btn-light">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>
                                    @permission('departments.manage')
                                        <a href="{{ route('admin.departments.edit', $department) }}" class="btn btn-sm btn-light">
                                            <i class="bi bi-pencil"></i> Ubah
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus divisi"
                                                data-delete-url="{{ route('admin.departments.destroy', $department) }}"
                                                data-delete-name="divisi {{ $department->name }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endpermission
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @else
        <x-admin.card title="Belum ada periode aktif">
            <x-admin.empty icon="bi-calendar-x" title="Struktur tidak dapat ditampilkan"
                           text="Departemen selalu terikat pada satu periode kepengurusan. Aktifkan periode terlebih dahulu.">
                @permission('management.manage')
                    <a href="{{ route('admin.periods.index') }}" class="btn btn-sm btn-primary">Kelola Periode</a>
                @endpermission
            </x-admin.empty>
        </x-admin.card>
    @endif
@endsection
