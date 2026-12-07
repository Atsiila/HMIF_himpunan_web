@extends('layouts.admin')

@section('title', 'Anggaran & Realisasi')
@section('page_title', 'Keuangan')

@section('content')
    <x-admin.header title="Anggaran & Realisasi"
        :subtitle="$period ? 'Pos anggaran periode ' . $period->name : 'Belum ada periode kepengurusan aktif'"
        :back="route('admin.finance.index')">
        @slot('actions')
            @permission('finance.manage')
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#budgetModal">
                    <i class="bi bi-plus-lg me-1"></i>Tambah pos anggaran
                </button>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <x-admin.stat label="Total anggaran" :value="rupiah($totalAnggaran)" icon="bi-piggy-bank" tone="primary" />
        </div>
        <div class="col-6 col-md-4">
            <x-admin.stat label="Realisasi tercatat" :value="rupiah($totalRealisasi)" icon="bi-graph-down" tone="warning" />
        </div>
        <div class="col-12 col-md-4">
            <x-admin.stat label="Sisa anggaran" :value="rupiah($sisa)" icon="bi-cash-stack" :tone="$sisa >= 0 ? 'success' : 'danger'" />
        </div>
    </div>

    <x-admin.card :title="$budgets->count().' pos anggaran'" bodyClass="p-0">
        @if ($budgets->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Pos anggaran</th>
                            <th>Program / Departemen</th>
                            <th class="text-end">Anggaran</th>
                            <th class="text-end">Realisasi</th>
                            <th class="text-end">Sisa</th>
                            <th style="min-width:160px">Pemakaian</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($budgets as $budget)
                            <tr>
                                <td>
                                    <div class="fw-semibold small">{{ $budget->name }}</div>
                                    <div class="text-muted" style="font-size:.72rem">
                                        Dialokasikan {{ $budget->allocated_at?->format('d/m/Y') ?? '—' }}
                                    </div>
                                </td>
                                <td class="small text-muted">
                                    {{ $budget->program?->name ?? ($budget->department?->name ?? 'Umum') }}
                                </td>
                                <td class="small text-end">{{ rupiah((float) $budget->amount) }}</td>
                                <td class="small text-end text-danger">{{ rupiah($budget->realized) }}</td>
                                <td class="small text-end fw-semibold {{ $budget->remaining >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ rupiah($budget->remaining) }}
                                </td>
                                <td>
                                    <div class="progress" style="height:8px">
                                        <div class="progress-bar {{ $budget->usage_percent > 100 ? 'bg-danger' : 'bg-primary' }}"
                                            style="width: {{ min(100, $budget->usage_percent) }}%"></div>
                                    </div>
                                    <span class="small text-muted">{{ $budget->usage_percent }}%</span>
                                </td>
                                <td class="text-end">
                                    @if ($budget->realizations->count())
                                        <button class="btn btn-sm btn-light" data-bs-toggle="collapse"
                                            data-bs-target="#real-{{ $budget->id }}" title="Lihat realisasi">
                                            <i class="bi bi-list-ul"></i>
                                        </button>
                                    @endif
                                    @permission('finance.manage')
                                        <button class="btn btn-sm btn-outline-danger"
                                            data-delete-url="{{ route('admin.finance.budgets.destroy', $budget) }}"
                                            data-delete-name="anggaran {{ $budget->name }}" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endpermission
                                </td>
                            </tr>
                            @foreach ($budget->realizations as $realization)
                                <tr class="collapse" id="real-{{ $budget->id }}">
                                    <td colspan="7" class="bg-light small ps-4">
                                        <i class="bi bi-arrow-right-short"></i>
                                        {{ $realization->transaction?->code ?? 'Realisasi manual' }} —
                                        {{ $realization->note ?: 'tanpa catatan' }}
                                        <span class="fw-semibold text-danger ms-1">{{ rupiah((float) $realization->amount) }}</span>
                                        <span class="text-muted ms-1">{{ $realization->realized_at?->format('d/m/Y') }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-admin.empty icon="bi-piggy-bank" title="Belum ada pos anggaran"
                text="Tambahkan pos anggaran agar realisasi transaksi dapat dipantau." />
        @endif
    </x-admin.card>
    @permission('finance.manage')
        <div class="modal fade" id="budgetModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form class="modal-content" method="POST" action="{{ route('admin.finance.budgets.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title h6">Tambah pos anggaran</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <x-form.input name="name" label="Nama pos" required placeholder="Mis. Anggaran pelatihan" />
                        <x-form.input name="amount" label="Nilai anggaran (Rp)" type="number" min="0" step="1000" required />
                        <x-form.select name="management_period_id" label="Periode" :options="$periodOptions"
                            :selected="$period?->id" placeholder="false" />
                        <x-form.select name="program_id" label="Program kerja" :options="$programOptions" />
                        <x-form.select name="department_id" label="Departemen" :options="$departmentOptions" />
                        <x-form.input name="allocated_at" label="Tanggal alokasi" type="date" :value="now()->toDateString()" />
                        <x-form.textarea name="notes" label="Catatan" rows="2" />
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-primary btn-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endpermission
@endsection
