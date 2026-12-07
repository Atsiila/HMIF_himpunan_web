@extends('layouts.admin')

@section('title', $member->full_name)
@section('page_title', 'Anggota')

@section('content')
    <x-admin.header :title="$member->full_name" :subtitle="'NIM ' . $member->nim . ' · ' . $member->study_program . ' · angkatan ' . $member->batch"
        back="{{ route('admin.members.index') }}">
        @slot('actions')
            @permission('members.update')
                <a href="{{ route('admin.members.edit', $member) }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-pencil"></i> Ubah data
                </a>
            @endpermission
            @permission('members.delete')
                <button type="button" class="btn btn-sm btn-outline-danger"
                        data-delete-url="{{ route('admin.members.destroy', $member) }}"
                        data-delete-name="anggota {{ $member->full_name }}">
                    <i class="bi bi-trash"></i> Hapus
                </button>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3">
        <div class="col-12 col-lg-4">
            <x-admin.card title="Profil Anggota">
                <div class="text-center mb-3">
                    <img src="{{ $member->photo_url }}" alt="Foto {{ $member->full_name }}"
                         class="rounded-circle border" width="132" height="132" loading="lazy">
                    <div class="mt-2"><x-status-badge :status="$member->status"/></div>
                </div>

                <dl class="row small mb-0">
                    <dt class="col-5 text-secondary">NIM</dt><dd class="col-7">{{ $member->nim }}</dd>
                    <dt class="col-5 text-secondary">Program studi</dt><dd class="col-7">{{ $member->study_program }}</dd>
                    <dt class="col-5 text-secondary">Angkatan</dt><dd class="col-7">{{ $member->batch }}</dd>
                    <dt class="col-5 text-secondary">Jenis kelamin</dt><dd class="col-7">{{ $member->gender === 'L' ? 'Laki-laki' : ($member->gender === 'P' ? 'Perempuan' : 'Belum diisi') }}</dd>
                    <dt class="col-5 text-secondary">Bergabung</dt><dd class="col-7">{{ $member->joined_at?->translatedFormat('d F Y') ?? '—' }}</dd>
                    <dt class="col-5 text-secondary">Email</dt><dd class="col-7 text-break">{{ $member->email ?? '—' }}</dd>
                    <dt class="col-5 text-secondary">Telepon</dt><dd class="col-7">{{ $member->phone ?? '—' }}</dd>
                    <dt class="col-5 text-secondary">Alamat</dt><dd class="col-7">{{ $member->address ?? '—' }}</dd>
                    <dt class="col-5 text-secondary">Akun login</dt>
                    <dd class="col-7">{{ $member->user?->email ?? 'Belum ditautkan' }}</dd>
                </dl>

                @if ($member->notes)
                    <hr>
                    <div class="small">
                        <div class="text-secondary fw-semibold mb-1">Catatan</div>
                        {{ $member->notes }}
                    </div>
                @endif
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-8">
            <x-admin.card title="Riwayat Jabatan" :actions="'Total ' . $assignments->count() . ' penugasan'" bodyClass="p-0">
                @if ($assignments->isEmpty())
                    <x-admin.empty icon="bi-briefcase" title="Belum pernah menjabat"
                                   text="Penugasan jabatan dibuat melalui menu Kepengurusan."/>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                            <tr class="small text-uppercase text-secondary">
                                <th>Jabatan</th>
                                <th>Periode</th>
                                <th class="d-none d-md-table-cell">Mulai</th>
                                <th>Status</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($assignments as $assignment)
                                @php $isNow = $assignment->ended_at === null || $assignment->ended_at->gte(now()); @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold small">{{ $assignment->position?->name ?? 'Jabatan dihapus' }}</div>
                                        <div class="text-secondary" style="font-size:.75rem">
                                            {{ $assignment->position?->department?->name ?? 'Bukan jabatan departemen' }}
                                            @if ($assignment->position?->division?->name)
                                                / {{ $assignment->position->division->name }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="small">{{ $assignment->period?->name ?? '—' }}</td>
                                    <td class="small d-none d-md-table-cell">{{ $assignment->started_at?->translatedFormat('d M Y') ?? '—' }}</td>
                                    <td>
                                        @if ($isNow)
                                            <span class="badge badge-soft-success">Sedang menjabat</span>
                                        @else
                                            <span class="badge badge-soft-info">
                                                Selesai {{ $assignment->ended_at?->translatedFormat('d M Y') }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="Kegiatan yang diikuti" :actions="'Absensi tercatat ' . $attendances->count() . ' kali'" bodyClass="p-0">
                @if ($attendances->isEmpty())
                    <x-admin.empty icon="bi-calendar-event" title="Belum ada catatan absensi"
                                   text="Absensi muncul setelah pengurus mencatat kehadiran pada modul Kegiatan."/>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($attendances as $attendance)
                            <li class="list-group-item d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <div class="small fw-semibold">{{ $attendance->event?->title ?? 'Kegiatan dihapus' }}</div>
                                    <div class="text-secondary" style="font-size:.75rem">
                                        {{ $attendance->event?->start_at?->translatedFormat('d F Y H:i') ?? '—' }}
                                        · absensi {{ $attendance->method === 'qr' ? 'scan QR' : 'manual' }}
                                    </div>
                                </div>
                                <x-status-badge :status="$attendance->event?->status ?? 'finished'"/>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-admin.card>

            <div class="row g-3">
                <div class="col-12 col-xl-6">
                    <x-admin.card title="Iuran Anggota" bodyClass="p-0">
                        @php $tunggal = $dues->sum(fn ($due) => max(0, (float) $due->amount - (float) $due->paid_amount)); @endphp
                        @if ($dues->isEmpty())
                            <x-admin.empty icon="bi-wallet2" title="Belum ada tagihan iuran"
                                           text="Tagihan dibuat bendahara melalui menu Keuangan → Iuran."/>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                    <tr class="small text-uppercase text-secondary">
                                        <th>Untuk</th>
                                        <th>Tagihan</th>
                                        <th>Bayar</th>
                                        <th>Status</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($dues as $due)
                                        <tr>
                                            <td>
                                                <div class="small fw-semibold">{{ $due->due_for?->translatedFormat('m/Y') }}</div>
                                                <div class="text-secondary" style="font-size:.72rem">{{ $periods->get($due->management_period_id)?->name ?? 'Periode' }}</div>
                                            </td>
                                            <td class="small">{{ rupiah($due->amount) }}</td>
                                            <td class="small">{{ rupiah($due->paid_amount) }}</td>
                                            <td><x-status-badge :status="$due->status"/></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="admin-card-body d-flex justify-content-between small">
                                <span class="text-secondary">Sisa tagihan</span>
                                <strong>{{ rupiah($tunggal) }}</strong>
                            </div>
                        @endif
                    </x-admin.card>
                </div>

                <div class="col-12 col-xl-6">
                    <x-admin.card title="Prestasi" bodyClass="p-0">
                        @if ($achievements->isEmpty())
                            <x-admin.empty icon="bi-trophy" title="Belum ada prestasi tercatat"
                                           text="Prestasi dicatat pada modul Konten → Prestasi."/>
                        @else
                            <ul class="list-group list-group-flush">
                                @foreach ($achievements as $achievement)
                                    <li class="list-group-item">
                                        <div class="d-flex justify-content-between gap-2">
                                            <span class="small fw-semibold">{{ $achievement->title }}</span>
                                            <span class="badge badge-soft-warning">{{ ucfirst($achievement->level) }}</span>
                                        </div>
                                        <div class="text-secondary" style="font-size:.75rem">
                                            {{ $achievement->organizer ?? 'Penyelenggara tidak diisi' }}
                                            · {{ $achievement->achieved_at?->translatedFormat('d F Y') }}
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </x-admin.card>
                </div>
            </div>

            <x-admin.card title="Peminjaman Inventaris" bodyClass="p-0">
                @if ($loans->isEmpty())
                    <x-admin.empty icon="bi-box-seam" title="Tidak ada peminjaman"
                                   text="Riwayat peminjaman barang muncul di sini setelah dicatat pada modul Inventaris."/>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                            <tr class="small text-uppercase text-secondary">
                                <th>Barang</th>
                                <th>Tanggal pinjam</th>
                                <th>Kembali</th>
                                <th>Status</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($loans as $loan)
                                <tr>
                                    <td class="small">{{ $loan->item?->name ?? 'Barang #' . $loan->inventory_item_id }}</td>
                                    <td class="small">{{ $loan->borrowed_at?->translatedFormat('d M Y') }}</td>
                                    <td class="small">{{ $loan->returned_at?->translatedFormat('d M Y') ?? '—' }}</td>
                                    <td><x-status-badge :status="$loan->status"/></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-admin.card>
        </div>
    </div>
@endsection
