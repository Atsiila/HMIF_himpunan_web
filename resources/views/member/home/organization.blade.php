@extends('layouts.member')

@section('title', 'Organisasi Saya')
@section('page_title', 'Struktur Organisasi')

@section('content')
    @php
        $tierLabels = [
            'ketua' => 'Ketua Umum',
            'wakil_ketua' => 'Wakil Ketua',
            'sekretaris' => 'Sekretaris',
            'bendahara' => 'Bendahara',
            'kepala_departemen' => 'Kepala Departemen',
            'kepala_divisi' => 'Kepala Divisi',
            'pengurus' => 'Pengurus',
            'anggota' => 'Anggota',
        ];
        $coreTiers = ['ketua', 'wakil_ketua', 'sekretaris', 'bendahara'];
    @endphp

    <x-admin.header title="Struktur Organisasi"
        :subtitle="($period?->name ?? 'Belum ada periode aktif').' · hanya jabatan aktif yang ditampilkan'" />

    <div class="row g-4">
        <div class="col-12 col-lg-4">
            <x-admin.card title="Jabatan Saya">
                @forelse ($myPositions as $assignment)
                    <div class="border rounded p-3 mb-2">
                        <div class="fw-bold">{{ $assignment->position->name }}</div>
                        <div class="small text-secondary">
                            {{ $tierLabels[$assignment->position->tier] ?? $assignment->position->tier }}
                            @if ($assignment->position->department)
                                · {{ $assignment->position->department->name }}
                            @elseif ($assignment->position->division)
                                · Divisi {{ $assignment->position->division->name }}
                            @endif
                        </div>
                        <div class="small text-secondary mt-1">
                            {{ $assignment->started_at?->format('d/m/Y') ?? '—' }}
                            s/d {{ $assignment->ended_at?->format('d/m/Y') ?? 'berjalan' }}
                        </div>
                    </div>
                @empty
                    <x-admin.empty icon="bi-person" title="Belum ada jabatan aktif"
                        text="Anda terdaftar sebagai anggota biasa pada periode ini." />
                @endforelse

                <div class="alert alert-light border small mb-0 mt-3">
                    <i class="bi bi-info-circle me-1"></i>
                    Data jabatan bersifat internal: hanya struktur periode aktif dan posisi Anda yang ditampilkan.
                </div>
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-8">
            <x-admin.card title="Pengurus Inti" bodyClass="p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <tbody>
                            @php $coreFound = false; @endphp
                            @foreach ($coreTiers as $tier)
                                @foreach ($tiers[$tier] ?? collect() as $position)
                                    @php $occupants = $position->assignments; @endphp
                                    @if ($occupants->isNotEmpty())
                                        @php $coreFound = true; @endphp
                                        @foreach ($occupants as $assignment)
                                            <tr>
                                                <td style="width:220px" class="small fw-semibold">{{ $tierLabels[$tier] }} — {{ $position->name }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <img src="{{ $assignment->member?->photo_url ?? asset('images/member-placeholder.svg') }}"
                                                            alt="" width="32" height="32" class="rounded-circle object-fit-cover bg-light">
                                                        <span class="{{ $assignment->member_id === $member->getKey() ? 'fw-bold text-primary' : '' }}">
                                                            {{ $assignment->member?->full_name ?? '—' }}
                                                            @if ($assignment->member_id === $member->getKey())
                                                                <span class="badge badge-soft-primary ms-1">Anda</span>
                                                            @endif
                                                        </span>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                @endforeach
                            @endforeach
                            @if (! $coreFound)
                                <tr>
                                    <td colspan="2">
                                        <x-admin.empty icon="bi-diagram-3" title="Belum ada pengurus inti"
                                            text="Struktur jabatan periode ini belum diisi oleh pengurus." />
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </x-admin.card>

            @foreach ($positions->whereNotIn('tier', $coreTiers)->groupBy(fn ($position) => $position->department?->name ?: ($position->division?->name ?: 'Unit lain')) as $groupName => $groupPositions)
                <x-admin.card :title="$groupName" bodyClass="p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr class="text-small text-secondary">
                                    <th style="width:260px">Jabatan</th>
                                    <th style="width:150px">Tingkat</th>
                                    <th>Penduduk Jabatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($groupPositions as $position)
                                    <tr>
                                        <td class="small fw-semibold">{{ $position->name }}</td>
                                        <td class="small">{{ $tierLabels[$position->tier] ?? $position->tier }}</td>
                                        <td>
                                            @forelse ($position->assignments as $assignment)
                                                <span class="badge badge-soft-{{ $assignment->member_id === $member->getKey() ? 'primary' : 'info' }} me-1 mb-1">
                                                    {{ $assignment->member?->full_name ?? '—' }}
                                                </span>
                                            @empty
                                                <span class="small text-secondary">Belum terisi</span>
                                            @endforelse
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-admin.card>
            @endforeach
        </div>
    </div>
@endsection
