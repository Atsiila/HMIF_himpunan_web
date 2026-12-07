@extends('layouts.admin')

@section('title', 'Papan Kepengurusan')
@section('page_title', 'Kepengurusan')

@section('content')
    <x-admin.header
        :title="'Papan Kepengurusan' . ($period ? ' — ' . $period->name : '')"
        :subtitle="$period
            ? 'Formasi pimpinan, jabatan per divisi, dan pemegangnya pada periode aktif.'
            : 'Aktifkan satu periode untuk menyusun kepengurusan.'">
        @slot('actions')
            @permission('management.manage')
                @if ($period)
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#assignModal">
                        <i class="bi bi-person-add"></i> Tugaskan Pengurus
                    </button>
                @endif
                <a href="{{ route('admin.periods.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-calendar-range"></i> Kelola Periode
                </a>
                <a href="{{ route('admin.management.positions.create') }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-briefcase"></i> Tambah Jabatan
                </a>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#tiersModal">
                    <i class="bi bi-sliders"></i> Tingkat Jabatan
                </button>
            @endpermission
        @endslot
    </x-admin.header>

    @if (! $period)
        <x-admin.card title="Belum ada periode aktif">
            <x-admin.empty icon="bi-calendar-x" title="Papan kepengurusan kosong"
                           text="Struktur jabatan dan pemegangnya selalu terikat pada satu periode. Aktifkan periode terlebih dahulu.">
                @permission('management.manage')
                    <a href="{{ route('admin.periods.create') }}" class="btn btn-sm btn-primary">Buat Periode</a>
                @endpermission
            </x-admin.empty>
        </x-admin.card>
    @else
        <x-admin.card title="Formasi Pimpinan" :actions="$core->count() . ' jabatan inti'" bodyClass="admin-card-body">
            @if ($core->isEmpty())
                <x-admin.empty icon="bi-person-badge-fill" title="Jabatan inti belum dibuat"
                               text="Tambahkan jabatan Ketua Umum, Wakil Ketua, Sekretaris, dan Bendahara.">
                    @permission('management.manage')
                        <a href="{{ route('admin.management.positions.create') }}" class="btn btn-sm btn-primary">Tambah Jabatan</a>
                    @endpermission
                </x-admin.empty>
            @else
                <div class="row g-3">
                    @foreach ($core as $position)
                        @include('admin.management._position-tile', ['position' => $position])
                    @endforeach
                </div>
            @endif
        </x-admin.card>

        @forelse ($departments as $department)
            <x-admin.card
                :title="$department->name"
                :actions="$department->code . ' · ' . $department->positions_count . ' jabatan' . ($department->divisions_count > 0 ? ' · ' . $department->divisions_count . ' sub-divisi' : '')"
                bodyClass="admin-card-body">
                @permission('departments.view')
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="small text-secondary">
                            Kepala divisi:
                            <strong>{{ $department->head?->full_name ?? 'belum ditunjuk' }}</strong>
                        </div>
                        <a href="{{ route('admin.departments.show', $department) }}" class="btn btn-sm btn-light">
                            Detail divisi <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                @endpermission

                <div class="row g-3">
                    @foreach (($departmentPositions[$department->getKey()] ?? collect())->filter(fn ($p) => $p->division_id === null) as $position)
                        @include('admin.management._position-tile', ['position' => $position])
                    @endforeach
                </div>

                @if ($department->divisions->isNotEmpty())
                    <div class="mt-3">
                        <div class="small fw-semibold text-uppercase text-secondary mb-2">Divisi</div>
                        <div class="row g-3">
                            @foreach ($department->divisions as $division)
                                <div class="col-12 col-md-6 col-xl-4">
                                    <div class="admin-card h-100">
                                        <div class="admin-card-header">
                                            <span>{{ $division->name }}</span>
                                            <span class="fw-normal small">{{ $division->code }}</span>
                                        </div>
                                        <div class="admin-card-body">
                                            <div class="small text-secondary mb-2">
                                                Kepala divisi: <strong>{{ $division->head?->full_name ?? 'belum ditunjuk' }}</strong>
                                            </div>
                                            @php
                                                $divisionPositions = $positions->filter(fn ($p) => $p->division_id === $division->getKey());
                                            @endphp
                                            @forelse ($divisionPositions as $position)
                                                @include('admin.management._position-tile', ['position' => $position, 'compact' => true])
                                            @empty
                                                <p class="small text-secondary mb-0">Belum ada jabatan pada divisi ini.</p>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (collect($departmentPositions[$department->getKey()] ?? [])->filter(fn ($p) => $p->division_id === null)->isEmpty() && $department->divisions->isEmpty())
                    <x-admin.empty icon="bi-diagram-3" title="Struktur belum terisi"
                                   text="Belum ada jabatan pada departemen ini. Tambahkan jabatan lalu tugaskan pengurus."/>
                @endif
            </x-admin.card>
        @empty
            <x-admin.card title="Departemen">
                <x-admin.empty icon="bi-diagram-3" title="Periode ini belum punya departemen"
                               text="Buat departemen agar jabatan dapat dikelompokkan per bidang kerja.">
                    @permission('departments.manage')
                        <a href="{{ route('admin.departments.create') }}" class="btn btn-sm btn-primary">Tambah Departemen</a>
                    @endpermission
                </x-admin.empty>
            </x-admin.card>
        @endforelse
    @endif

    @permission('management.manage')
        <div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('admin.management.assign') }}" class="modal-content" data-validate novalidate>
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title h6">Tugaskan Pengurus</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-secondary">
                            Penugasan tercatat pada periode aktif <strong>{{ $period?->name }}</strong>.
                            Satu anggota tidak dapat dua kali memegang jabatan yang sama pada periode yang sama.
                        </p>
                        <x-form.select name="position_id" label="Jabatan" :options="$positionOptions" required
                                       placeholder="— Pilih jabatan —"/>
                        <x-form.select name="member_id" label="Anggota" :options="$memberOptions" required
                                       placeholder="— Pilih anggota —" hint="Hanya anggota berstatus aktif yang dapat ditugaskan."/>
                        <div class="row g-3">
                            <x-form.input name="started_at" label="Mulai menjabat" col="col-12 col-md-6" type="date"
                                          :value="$period?->start_date?->format('Y-m-d')"/>
                            <x-form.input name="ended_at" label="Selesai menjabat" col="col-12 col-md-6" type="date"
                                          :value="$period?->end_date?->format('Y-m-d')"/>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan penugasan</button>
                    </div>
                </form>
            </div>
        </div>
        @include('admin.management._tiers-modal', ['tierRows' => $tierRows])
    @endpermission
@endsection

@push('scripts')
    <script>
        // Tombol "Tugaskan" pada tiap jabatan mengisi modal dan membuka formnya.
        document.querySelectorAll('[data-assign-open]').forEach((button) => {
            button.addEventListener('click', () => {
                const select = document.querySelector('#assignModal select[name="position_id"]');

                if (select) {
                    select.value = button.dataset.assignOpen;
                }

                new window.bootstrap.Modal(document.querySelector('#assignModal')).show();
            });
        });
    </script>
@endpush
