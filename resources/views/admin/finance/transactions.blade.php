@extends('layouts.admin')

@section('title', 'Transaksi Keuangan')
@section('page_title', 'Keuangan')

@section('content')
    <x-admin.header title="Transaksi Keuangan" subtitle="Seluruh pemasukan dan pengeluaran organisasi">
        @slot('actions')
            <a href="{{ route('admin.finance.index') }}" class="btn btn-sm btn-light"><i class="bi bi-speedometer2 me-1"></i>Ringkasan</a>
            @permission('finance.manage')
                <a href="{{ route('admin.finance.transactions.create') }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>Catat Transaksi
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <x-admin.stat label="Pemasukan (disetujui)" :value="rupiah($ringkasMasuk)" icon="bi-arrow-down-left-circle" tone="success" />
        </div>
        <div class="col-6 col-md-4">
            <x-admin.stat label="Pengeluaran (disetujui)" :value="rupiah($ringkasKeluar)" icon="bi-arrow-up-right-circle" tone="danger" />
        </div>
        <div class="col-12 col-md-4">
            <x-admin.stat label="Saldo saringan ini" :value="rupiah($ringkasMasuk - $ringkasKeluar)" icon="bi-wallet2"
                :tone="($ringkasMasuk - $ringkasKeluar) >= 0 ? 'primary' : 'warning'" />
        </div>
    </div>

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <x-form.input name="q" label="Cari" :value="$filters['q'] ?? ''" placeholder="Kode atau uraian" col="mb-0" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="type" label="Tipe" col="mb-0" data-auto-submit
                    :options="['income' => 'Pemasukan', 'expense' => 'Pengeluaran']" :selected="$filters['type'] ?? ''" placeholder="Semua" />
            </div>
            <div class="col-6 col-md-3">
                <x-form.select name="kategori" label="Kategori" col="mb-0" data-auto-submit
                    :options="$categoryOptions" :selected="$filters['kategori'] ?? ''" placeholder="Semua kategori" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="status" label="Status" col="mb-0" data-auto-submit
                    :options="['draft' => 'Draf', 'pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']"
                    :selected="$filters['status'] ?? ''" placeholder="Semua" />
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold" for="bulan">Bulan</label>
                <input type="month" id="bulan" name="bulan" value="{{ $filters['bulan'] ?? '' }}"
                    class="form-control form-control-sm" data-auto-submit>
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
                <a href="{{ route('admin.finance.transactions') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card :title="$transactions->total().' transaksi'" bodyClass="p-0">
        @if ($transactions->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Tanggal</th>
                            <th>Tipe</th>
                            <th>Kategori</th>
                            <th>Uraian</th>
                            <th>Program / Departemen</th>
                            <th class="text-end">Jumlah</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $transaction)
                            <tr>
                                <td class="small fw-semibold">
                                    <a href="{{ route('admin.finance.transactions.show', $transaction) }}" class="text-decoration-none">
                                        {{ $transaction->code }}
                                    </a>
                                </td>
                                <td class="small">{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                                <td><x-status-badge :status="$transaction->type" /></td>
                                <td class="small">{{ $transaction->category?->name ?? '—' }}</td>
                                <td class="small">
                                    {{ Str::limit($transaction->uraian, 60) }}
                                    <div class="text-muted" style="font-size:.72rem">Metode: {{ $transaction->payment_method_label }}</div>
                                </td>
                                <td class="small text-muted">
                                    {{ $transaction->program?->name ?? ($transaction->department?->name ?? 'Tidak terkait') }}
                                </td>
                                <td class="small text-end fw-semibold {{ $transaction->type === 'income' ? 'text-success' : 'text-danger' }}">
                                    {{ $transaction->type === 'income' ? '+' : '-' }}{{ rupiah((float) $transaction->amount) }}
                                </td>
                                <td><x-status-badge :status="$transaction->status" /></td>
                                <td class="text-end text-nowrap">
                                    @if ($transaction->hasEvidence())
                                        <a href="{{ route('admin.finance.transactions.show', ['transaction' => $transaction, 'bukti' => 1]) }}"
                                            target="_blank" class="btn btn-sm btn-outline-secondary" title="Lihat bukti (disimpan privat)">
                                            <i class="bi bi-paperclip"></i>
                                        </a>
                                    @endif
                                    @permission('finance.manage')
                                        @if ($transaction->isEditable())
                                            <a href="{{ route('admin.finance.transactions.edit', $transaction) }}"
                                                class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil"></i></a>
                                            <button class="btn btn-sm btn-outline-danger" title="Hapus"
                                                data-delete-url="{{ route('admin.finance.transactions.destroy', $transaction) }}"
                                                data-delete-name="transaksi {{ $transaction->code }}"><i class="bi bi-trash"></i></button>
                                        @endif
                                    @endpermission
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $transactions->links() }}</div>
        @else
            <x-admin.empty icon="bi-receipt" title="Belum ada transaksi" text="Coba longgarkan saringan atau catat transaksi pertama." />
        @endif
    </x-admin.card>
@endsection
