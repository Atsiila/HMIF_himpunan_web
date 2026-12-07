@extends('layouts.admin')

@section('title', 'Daftar Anggota')
@section('page_title', 'Anggota')

@section('content')
    <x-admin.header
        title="Data Anggota"
        :subtitle="'Periode aktif: ' . ($activePeriod?->name ?? 'belum ada periode aktif')">
        @slot('actions')
            @permission('members.export')
                <a href="{{ route('admin.members.export', request()->query()) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Ekspor Excel
                </a>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#importModal">
                    <i class="bi bi-upload"></i> Impor
                </button>
            @endpermission
            @permission('members.create')
                <a href="{{ route('admin.members.create') }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-person-plus-fill"></i> Tambah Anggota
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Total anggota" :value="$totals['total']" icon="bi-people-fill" tone="primary"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Anggota aktif" :value="$totals['aktif']" icon="bi-person-check-fill" tone="success"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Alumni" :value="$totals['alumni']" icon="bi-graduation-cap" tone="info"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Belum punya akun" :value="$totals['tanpa_akun']" icon="bi-person-x-fill" tone="warning"/>
        </div>
    </div>

    <x-admin.card title="Filter & Pencarian" bodyClass="admin-card-body">
        <form method="GET" action="{{ route('admin.members.index') }}" class="row g-2 align-items-end">
            <x-form.input
                name="q"
                label="Cari nama / NIM / email"
                col="col-12 col-md-4"
                placeholder="Contoh: Andi atau 2023TI001"
                :value="request('q')"/>

            <x-form.select name="status" label="Status" col="col-6 col-md-2" :options="$statuses"
                :selected="request('status')" placeholder="Semua status"/>

            <x-form.select name="batch" label="Angkatan" col="col-6 col-md-2"
                :options="$batches->mapWithKeys(fn ($b) => [$b => $b])->all()"
                :selected="request('batch')" placeholder="Semua angkatan"/>

            <x-form.select name="department_id" label="Departemen" col="col-12 col-md-2" :options="$departments"
                :selected="request('department_id')" placeholder="Semua departemen"/>

            <div class="col-12 d-flex flex-wrap gap-2 mt-2">
                <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-search"></i> Terapkan</button>
                <a href="{{ route('admin.members.index') }}" class="btn btn-sm btn-light">Reset</a>
                <span class="small text-secondary align-self-center">
                    Menampilkan {{ $members->firstItem() ?? 0 }}–{{ $members->lastItem() ?? 0 }} dari {{ $members->total() }} anggota
                </span>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Daftar Anggota" :actions="$members->total() . ' data tersimpan'" bodyClass="p-0">
        @if ($members->isEmpty())
            <x-admin.empty icon="bi-person-search" title="Belum ada anggota"
                text="Tambahkan anggota baru atau gunakan berkas impor sesuai template.">
                @permission('members.create')
                    <a href="{{ route('admin.members.create') }}" class="btn btn-sm btn-primary">Tambah Anggota</a>
                @endpermission
            </x-admin.empty>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr class="small text-uppercase text-secondary">
                        <th>Anggota</th>
                        <th>Angkatan</th>
                        <th class="d-none d-md-table-cell">Kontak</th>
                        <th>Jabatan aktif</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($members as $member)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $member->photo_url }}" alt="Foto {{ $member->full_name }}"
                                         width="40" height="40" class="rounded-circle border" loading="lazy">
                                    <div class="lh-sm">
                                        <a href="{{ route('admin.members.show', $member) }}" class="fw-semibold text-decoration-none">
                                            {{ $member->full_name }}
                                        </a>
                                        <div class="small text-secondary">{{ $member->nim }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="small fw-semibold">{{ $member->batch }}</div>
                                <div class="small text-secondary d-none d-lg-block">{{ Str::limit($member->study_program, 18) }}</div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                <div class="small">{{ $member->email ?? '—' }}</div>
                                <div class="small text-secondary">{{ $member->phone ?? '—' }}</div>
                            </td>
                            <td>
                                @php $held = $positions->get($member->getKey(), collect()); @endphp
                                @forelse ($held as $assignment)
                                    <span class="badge badge-soft-primary mb-1">{{ $assignment->position?->name ?? 'Jabatan' }}</span>
                                @empty
                                    <span class="small text-secondary">Tidak ada</span>
                                @endforelse
                            </td>
                            <td><x-status-badge :status="$member->status"/></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.members.show', $member) }}" class="btn btn-sm btn-light" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @permission('members.update')
                                    <a href="{{ route('admin.members.edit', $member) }}" class="btn btn-sm btn-light" title="Ubah">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endpermission
                                @permission('members.delete')
                                    <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus"
                                            data-delete-url="{{ route('admin.members.destroy', $member) }}"
                                            data-delete-name="anggota {{ $member->full_name }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @endpermission
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="admin-card-body">
                {{ $members->links() }}
            </div>
        @endif
    </x-admin.card>

    @permission('members.export')
        <div class="modal fade" id="importModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('admin.members.import') }}"
                      enctype="multipart/form-data" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title h6">Impor Anggota</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-secondary">
                            Unggah berkas <strong>xlsx</strong> atau <strong>csv</strong>. Baris pertama wajib header
                            sesuai template. NIM yang sudah ada akan diperbarui, NIM baru akan dibuat.
                        </p>
                        <x-form.file name="file" label="Berkas anggota" accept=".xlsx,.xls,.csv" required
                                     hint="Maksimal 5 MB. Baris gagal akan dilaporkan dan dilewati tanpa membatalkan impor."/>
                        <div class="d-flex flex-wrap gap-2 small">
                            <a href="{{ route('admin.members.import-template') }}" class="text-decoration-none">
                                <i class="bi bi-download"></i> Unduh template (.xlsx)
                            </a>
                            <span class="text-secondary">|</span>
                            <a href="{{ route('admin.members.import-template', ['format' => 'csv']) }}" class="text-decoration-none">
                                <i class="bi bi-download"></i> Unduh template (.csv)
                            </a>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">Mulai impor</button>
                    </div>
                </form>
            </div>
        </div>
    @endpermission
@endsection
