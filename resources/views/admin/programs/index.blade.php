@extends('layouts.admin')

@section('title', 'Program Kerja')
@section('page_title', 'Program Kerja')

@section('content')
    <x-admin.header title="Program Kerja" subtitle="Daftar program kerja periode aktif">
        @slot('actions')
            @permission('programs.manage')
                <a href="{{ route('admin.programs.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Program
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <x-form.input name="q" label="Cari" :value="request('q')" placeholder="Nama atau kode program" col="mb-0" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="status" label="Status" :options="$statuses" :selected="request('status')" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-3">
                <x-form.select name="department" label="Departemen" :options="$departments->pluck('name', 'id')" :selected="request('department')" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-3">
                <x-form.select name="pic" label="Penanggung Jawab" :options="$members->pluck('full_name', 'id')" :selected="request('pic')" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
                <a href="{{ route('admin.programs.index') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="{{ $programs->total() }} program" bodyClass="p-0">
        @if ($programs->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Program</th>
                            <th>Departemen</th>
                            <th>PIC</th>
                            <th>Status</th>
                            <th style="min-width:150px">Progres</th>
                            <th>Anggaran</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($programs as $program)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.programs.show', $program) }}" class="fw-semibold text-decoration-none text-dark">{{ $program->name }}</a>
                                    <div class="text-muted small">{{ $program->code }}</div>
                                </td>
                                <td class="small">{{ $program->department?->name ?? '—' }}</td>
                                <td class="small">{{ $program->pic?->full_name ?? '—' }}</td>
                                <td><x-status-badge :status="$program->status" /></td>
                                <td>
                                    <div class="progress" style="height:8px">
                                        <div class="progress-bar bg-primary" style="width: {{ $program->progress }}%"></div>
                                    </div>
                                    <span class="small text-muted">{{ $program->progress }}%</span>
                                </td>
                                <td class="small">{{ rupiah($program->budget) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.programs.show', $program) }}" class="btn btn-sm btn-light" title="Detail"><i class="bi bi-eye"></i></a>
                                    @permission('programs.manage')
                                        <a href="{{ route('admin.programs.edit', $program) }}" class="btn btn-sm btn-light" title="Ubah"><i class="bi bi-pencil"></i></a>
                                        <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.programs.destroy', $program) }}" data-delete-name="program {{ $program->name }}"><i class="bi bi-trash"></i></button>
                                    @endpermission
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $programs->links() }}</div>
        @else
            <x-admin.empty icon="bi-list-check" title="Belum ada program kerja" text="Coba ubah filter atau tambahkan program baru." />
        @endif
    </x-admin.card>
@endsection
