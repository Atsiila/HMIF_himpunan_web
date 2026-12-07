@extends('layouts.admin')

@section('title', $department->name)
@section('page_title', 'Divisi')

@section('content')
    <x-admin.header :title="$department->name"
        :subtitle="$department->code . ' · periode ' . ($period?->name ?? '-')"
        back="{{ route('admin.departments.index') }}">
        @slot('actions')
            <span class="align-self-center">
                <x-status-badge :status="$department->is_published ? 'published' : 'draft'"
                                :label="$department->is_published ? 'Publik' : 'Draf'"/>
            </span>
            @permission('departments.manage')
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addDivisionModal">
                    <i class="bi bi-plus-lg"></i> Tambah Sub-Divisi
                </button>
                <a href="{{ route('admin.departments.edit', $department) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil"></i> Ubah divisi
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Sub-Divisi" :value="$divisions->count()" icon="bi-nested" tone="primary"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Jabatan" :value="$positions->count()" icon="bi-briefcase-fill" tone="navy"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Anggota" :value="$members->count()" icon="bi-people-fill" tone="success"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Program kerja" :value="$programs->count()" icon="bi-list-check" tone="info"/>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <x-admin.card title="Divisi" :actions="$divisions->count() . ' divisi'" bodyClass="p-0">
                @if ($divisions->isEmpty())
                    <x-admin.empty icon="bi-nested" title="Belum ada divisi"
                                   text="Divisi memecah bidang kerja departemen. Tambahkan melalui tombol di atas.">
                        @permission('departments.manage')
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addDivisionModal">
                                Tambah Divisi
                            </button>
                        @endpermission
                    </x-admin.empty>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                            <tr class="small text-uppercase text-secondary">
                                <th>Divisi</th>
                                <th class="d-none d-md-table-cell">Kepala divisi</th>
                                <th>Jabatan</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($divisions as $division)
                                <tr>
                                    <td>
                                        <div class="small fw-semibold">{{ $division->name }}</div>
                                        <div class="text-secondary" style="font-size:.72rem">{{ $division->code }}</div>
                                    </td>
                                    <td class="small d-none d-md-table-cell">{{ $division->head?->full_name ?? 'belum ditunjuk' }}</td>
                                    <td class="small">{{ $division->positions_count }}</td>
                                    <td class="text-end text-nowrap">
                                        @permission('departments.manage')
                                            <button type="button" class="btn btn-sm btn-light" title="Ubah divisi"
                                                    data-bs-toggle="modal" data-bs-target="#editDivision-{{ $division->getKey() }}">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus divisi"
                                                    data-delete-url="{{ route('admin.departments.divisions.destroy', $division) }}"
                                                    data-delete-name="divisi {{ $division->name }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        @endpermission
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Modal ubah divisi diletakkan di luar tabel agar struktur HTML tetap valid. --}}
                    @foreach ($divisions as $division)
                        <div class="modal fade" id="editDivision-{{ $division->getKey() }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <form method="POST"
                                      action="{{ route('admin.departments.divisions.update', $division) }}"
                                      enctype="multipart/form-data" class="modal-content">
                                    @csrf
                                    @method('PUT')
                                    <div class="modal-header">
                                        <h5 class="modal-title h6">Ubah Divisi {{ $division->name }}</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                    </div>
                                    <div class="modal-body">
                                        <x-form.input name="name" label="Nama divisi" required :value="$division->name"/>
                                        <x-form.input name="code" label="Kode divisi" required :value="$division->code"/>
                                        <x-form.select name="head_member_id" label="Kepala divisi"
                                                       :options="$memberOptions" :selected="$division->head_member_id"
                                                       placeholder="— Belum ditunjuk —"/>
                                        <x-form.textarea name="description" label="Deskripsi" rows="3" :value="$division->description"/>
                                        <div class="row g-3">
                                            <x-form.input name="sort_order" label="Urutan" col="col-6" type="number" :value="$division->sort_order ?? 0"/>
                                            <div class="col-6">
                                                <x-form.switch name="is_published" label="Publik di website" text="Tampilkan"
                                                               :checked="(bool) $division->is_published"/>
                                            </div>
                                        </div>
                                        <x-form.file name="image" label="Foto divisi" accept=".jpg,.jpeg,.png,.webp"
                                                     :preview="$division->image ? asset('storage/' . $division->image) : null"/>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                @endif
            </x-admin.card>

            <x-admin.card title="Jabatan & Pemegang" :actions="$positions->count() . ' jabatan'" bodyClass="p-0">
                @if ($positions->isEmpty())
                    <x-admin.empty icon="bi-briefcase" title="Belum ada jabatan"
                                   text="Jabatan dibuat pada menu Kepengurusan, lalu diikat ke departemen ini.">
                        @permission('management.manage')
                            <a href="{{ route('admin.management.positions.create') }}" class="btn btn-sm btn-primary">Buat Jabatan</a>
                        @endpermission
                    </x-admin.empty>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                            <tr class="small text-uppercase text-secondary">
                                <th>Jabatan</th>
                                <th class="d-none d-md-table-cell">Divisi</th>
                                <th>Pemegang</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($positions as $position)
                                <tr>
                                    <td>
                                        <div class="small fw-semibold">{{ $position->name }}</div>
                                        <div class="text-secondary" style="font-size:.72rem">{{ $position->code }}</div>
                                    </td>
                                    <td class="small d-none d-md-table-cell">{{ $position->division?->name ?? '—' }}</td>
                                    <td>
                                        @php $holders = $position->assignments; @endphp
                                        @forelse ($holders as $assignment)
                                            <a href="{{ $assignment->member ? route('admin.members.show', $assignment->member) : '#' }}"
                                               class="badge badge-soft-primary text-decoration-none">
                                                {{ $assignment->member?->full_name ?? 'Anggota dihapus' }}
                                            </a>
                                        @empty
                                            <span class="small text-secondary">Belum terisi</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="Anggota Departemen" :actions="$members->count() . ' pengurus'" bodyClass="p-0">
                @if ($members->isEmpty())
                    <x-admin.empty icon="bi-people" title="Belum ada anggota"
                                   text="Anggota muncul setelah penugasan jabatan pada departemen atau divisinya."/>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                            <tr class="small text-uppercase text-secondary">
                                <th>Nama</th>
                                <th class="d-none d-sm-table-cell">Angkatan</th>
                                <th>Status</th>
                                <th class="text-end">Berkas</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($members as $member)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="{{ $member->photo_url }}" alt="" width="34" height="34"
                                                 class="rounded-circle border" loading="lazy">
                                            <div class="lh-sm">
                                                <a href="{{ route('admin.members.show', $member) }}"
                                                   class="small fw-semibold text-decoration-none">{{ $member->full_name }}</a>
                                                <div class="text-secondary" style="font-size:.72rem">{{ $member->nim }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small d-none d-sm-table-cell">{{ $member->batch }}</td>
                                    <td><x-status-badge :status="$member->status"/></td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.members.show', $member) }}" class="btn btn-sm btn-light">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-admin.card>
        </div>

        <div class="col-12 col-xl-4">
            <x-admin.card title="Tentang Departemen">
                @if ($department->logo)
                    <img src="{{ asset('storage/' . $department->logo) }}" alt="Logo {{ $department->name }}"
                         width="72" height="72" class="rounded border bg-white p-1 mb-2">
                @endif
                <p class="small text-secondary mb-2">{{ $department->description ?: 'Deskripsi belum diisi.' }}</p>
                <dl class="row small mb-0">
                    <dt class="col-5 text-secondary">Slug</dt><dd class="col-7 text-break">{{ $department->slug }}</dd>
                    <dt class="col-5 text-secondary">Kepala</dt><dd class="col-7">{{ $department->head?->full_name ?? 'belum ditunjuk' }}</dd>
                    <dt class="col-5 text-secondary">Urutan</dt><dd class="col-7">{{ $department->sort_order }}</dd>
                </dl>
            </x-admin.card>

            <x-admin.card title="Program Kerja" :actions="$programs->count() . ' program'" bodyClass="p-0">
                @if ($programs->isEmpty())
                    <x-admin.empty icon="bi-list-check" title="Belum ada program kerja"
                                   text="Program kerja departemen dibuat pada modul Program Kerja."/>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($programs as $program)
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <a href="{{ route('admin.programs.show', $program) }}" class="small fw-semibold text-decoration-none">
                                        {{ $program->name }}
                                    </a>
                                    <x-status-badge :status="$program->status"/>
                                </div>
                                <div class="progress mt-2" style="height:6px" role="progressbar"
                                     aria-label="Progres {{ $program->name }}" aria-valuenow="{{ $program->progress }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar" style="width: {{ $program->progress }}%"></div>
                                </div>
                                <div class="text-secondary mt-1" style="font-size:.72rem">
                                    PIC: {{ $program->pic?->full_name ?? 'belum ditentukan' }} · {{ rupiah($program->budget) }}
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-admin.card>

            <x-admin.card title="Kegiatan Departemen" :actions="$events->count() . ' kegiatan'" bodyClass="p-0">
                @if ($events->isEmpty())
                    <x-admin.empty icon="bi-calendar-event" title="Belum ada kegiatan"
                                   text="Kegiatan yang menautkan departemen ini akan tampil di sini."/>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($events as $event)
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="small fw-semibold">{{ $event->title }}</span>
                                    <x-status-badge :status="$event->status"/>
                                </div>
                                <div class="text-secondary" style="font-size:.72rem">
                                    {{ $event->start_at?->translatedFormat('d F Y H:i') ?? '—' }}
                                    @if ($event->location) · {{ $event->location }} @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-admin.card>
        </div>
    </div>

    @permission('departments.manage')
        <div class="modal fade" id="addDivisionModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('admin.departments.divisions.store', $department) }}"
                      enctype="multipart/form-data" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title h6">Tambah Divisi — {{ $department->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <x-form.input name="name" label="Nama divisi" required placeholder="Contoh: Divisi Konten"/>
                        <x-form.input name="code" label="Kode divisi" required placeholder="Contoh: DIV-HUPMAS-1"/>
                        <x-form.select name="head_member_id" label="Kepala divisi" :options="$memberOptions"
                                       placeholder="— Belum ditunjuk —"/>
                        <x-form.textarea name="description" label="Deskripsi" rows="3"/>
                        <div class="row g-3">
                            <x-form.input name="sort_order" label="Urutan" col="col-6" type="number" :value="0"/>
                            <div class="col-6">
                                <x-form.switch name="is_published" label="Publik" text="Tampilkan di website" :checked="true"/>
                            </div>
                        </div>
                        <x-form.file name="image" label="Foto divisi" accept=".jpg,.jpeg,.png,.webp"/>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan divisi</button>
                    </div>
                </form>
            </div>
        </div>
    @endpermission
@endsection
