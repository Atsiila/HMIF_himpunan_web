@extends('layouts.admin')

@section('title', $period->name)
@section('page_title', 'Periode')

@section('content')
    <x-admin.header :title="$period->name" :subtitle="'Kode ' . $period->code . ' · rentang ' . $period->year_start . '–' . $period->year_end"
        back="{{ route('admin.periods.index') }}">
        @slot('actions')
            <span class="align-self-center"><x-status-badge :status="$period->status"/></span>
            @permission('management.manage')
                @if ($period->status !== 'active')
                    <form method="POST" action="{{ route('admin.periods.activate', $period) }}" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-sm btn-success"><i class="bi bi-play-circle"></i> Aktifkan</button>
                    </form>
                @endif
                <a href="{{ route('admin.periods.edit', $period) }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-pencil"></i> Ubah
                </a>
            @endpermission
            @permission('management.archive')
                @if ($period->status !== 'archived')
                    <form method="POST" action="{{ route('admin.periods.archive', $period) }}" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-sm btn-outline-info"><i class="bi bi-archive-fill"></i> Arsipkan</button>
                    </form>
                @endif
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Departemen" :value="$period->departments_count" icon="bi-diagram-3-fill" tone="primary"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Divisi" :value="$period->divisions_count" icon="bi-nested" tone="info"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Jabatan" :value="$period->positions_count" icon="bi-briefcase-fill" tone="navy"
                          :hint="$period->assignments_count . ' penugasan tercatat'"/>
        </div>
        <div class="col-6 col-lg-3">
            <x-admin.stat label="Program kerja" :value="$period->programs_count" icon="bi-list-check" tone="success"
                          :hint="$activeMembers . ' pengurus aktif'"/>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-4">
            <x-admin.card title="Informasi Periode">
                <dl class="row small mb-0">
                    <dt class="col-5 text-secondary">Rentang tahun</dt><dd class="col-7">{{ $period->year_start }}–{{ $period->year_end }}</dd>
                    <dt class="col-5 text-secondary">Mulai</dt><dd class="col-7">{{ $period->start_date?->translatedFormat('d F Y') ?? '—' }}</dd>
                    <dt class="col-5 text-secondary">Selesai</dt><dd class="col-7">{{ $period->end_date?->translatedFormat('d F Y') ?? '—' }}</dd>
                    <dt class="col-5 text-secondary">Tampil di arsip</dt><dd class="col-7">{{ $period->show_in_archive ? 'Ya' : 'Tidak' }}</dd>
                </dl>
                @if ($period->description)
                    <hr>
                    <p class="small text-secondary mb-0">{{ $period->description }}</p>
                @endif
            </x-admin.card>

            <x-admin.card title="Formasi Pimpinan" bodyClass="p-0">
                @if ($corePositions->isEmpty())
                    <x-admin.empty icon="bi-person-badge" title="Belum ada jabatan inti"
                                   text="Tambahkan jabatan Ketua/Wakil/Sekretaris/Bendahara pada menu Kepengurusan."/>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($corePositions as $position)
                            <li class="list-group-item">
                                <div class="small fw-semibold">{{ $position->name }}</div>
                                @forelse ($position->assignments as $assignment)
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $assignment->member?->photo_url ?? asset('images/member-placeholder.svg') }}"
                                             width="28" height="28" class="rounded-circle border" alt="">
                                        <a href="{{ $assignment->member ? route('admin.members.show', $assignment->member) : '#' }}"
                                           class="small text-decoration-none">
                                            {{ $assignment->member?->full_name ?? 'Anggota dihapus' }}
                                        </a>
                                    </div>
                                @empty
                                    <span class="small text-secondary">Belum terisi</span>
                                @endforelse
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-8">
            <x-admin.card title="Struktur Departemen" :actions="$departments->count() . ' departemen'" bodyClass="p-0">
                @if ($departments->isEmpty())
                    <x-admin.empty icon="bi-diagram-3" title="Belum ada departemen"
                                   text="Departemen periode ini dibuat melalui menu Departemen & Divisi.">
                        @permission('departments.manage')
                            <a href="{{ route('admin.departments.create') }}" class="btn btn-sm btn-primary">Tambah Departemen</a>
                        @endpermission
                    </x-admin.empty>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                            <tr class="small text-uppercase text-secondary">
                                <th>Departemen</th>
                                <th class="d-none d-md-table-cell">Kepala</th>
                                <th>Divisi</th>
                                <th>Jabatan</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($departments as $department)
                                <tr>
                                    <td>
                                        <div class="small fw-semibold">{{ $department->name }}</div>
                                        <div class="text-secondary" style="font-size:.72rem">{{ $department->code }}</div>
                                    </td>
                                    <td class="small d-none d-md-table-cell">{{ $department->head?->full_name ?? 'Belum ditunjuk' }}</td>
                                    <td class="small">{{ $department->divisions_count }}</td>
                                    <td class="small">{{ $department->positions_count }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.departments.show', $department) }}" class="btn btn-sm btn-light">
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

            <x-admin.card title="Tindakan Periode">
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.management.index') }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-briefcase-fill"></i> Buka papan kepengurusan
                    </a>
                    @permission('departments.manage')
                        <a href="{{ route('admin.departments.index') }}" class="btn btn-sm btn-light">
                            <i class="bi bi-diagram-3"></i> Kelola departemen
                        </a>
                    @endpermission
                    @permission('programs.manage')
                        <a href="{{ route('admin.programs.index') }}" class="btn btn-sm btn-light">
                            <i class="bi bi-list-check"></i> Program kerja periode
                        </a>
                    @endpermission
                </div>

                @if ($period->status === 'draft')
                    <p class="small text-secondary mt-3 mb-0">
                        Periode ini masih draft dan dapat dihapus. Setelah diaktifkan, data periode menjadi riwayat permanen.
                    </p>
                @elseif ($period->status === 'archived')
                    <p class="small text-secondary mt-3 mb-0">
                        Periode arsip: seluruh struktur, penugasan, program, dan transaksi tetap dapat dibuka untuk keperluan
                        laporan dan website bagian arsip.
                    </p>
                @else
                    <p class="small text-secondary mt-3 mb-0">
                        Periode aktif: seluruh data baru (departemen, jabatan, program, transaksi) akan menunjuk periode ini.
                    </p>
                @endif
            </x-admin.card>
        </div>
    </div>
@endsection
