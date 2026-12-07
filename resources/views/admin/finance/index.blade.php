@extends('layouts.admin')

@section('title', 'Keuangan')
@section('page_title', 'Keuangan')

@section('content')
    <x-admin.header :title="'Keuangan' . ($period ? ' — ' . $period->name : '')"
        :subtitle="'Saldo transaksi yang sudah disetujui pada periode aktif'">
        @slot('actions')
            @permission('finance.manage')
                <a href="{{ route('admin.finance.categories') }}" class="btn btn-sm btn-light"><i class="bi bi-tags me-1"></i>Kategori</a>
                <a href="{{ route('admin.finance.transactions.create') }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>Catat Transaksi
                </a>
            @endpermission
            @permission('finance.dues')
                <a href="{{ route('admin.finance.dues') }}" class="btn btn-sm btn-light"><i class="bi bi-cash-coin me-1"></i>Iuran</a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <x-admin.stat label="Saldo periode aktif" :value="rupiah($saldo)" icon="bi-wallet2"
                :tone="$saldo >= 0 ? 'success' : 'danger'" :hint="$period?->code ?? 'tanpa periode'" />
        </div>
        <div class="col-6 col-xl-3">
            <x-admin.stat label="Total pemasukan" :value="rupiah($totalMasuk)" icon="bi-arrow-down-left-circle" tone="primary" />
        </div>
        <div class="col-6 col-xl-3">
            <x-admin.stat label="Total pengeluaran" :value="rupiah($totalKeluar)" icon="bi-arrow-up-right-circle" tone="danger" />
        </div>
        <div class="col-6 col-xl-3">
            <x-admin.stat label="Transaksi disetujui" :value="number_format($jumlahTransaksi)" icon="bi-receipt" tone="info" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <x-admin.card title="Pemasukan & pengeluaran 12 bulan" :actions="'bulan ' . $bulanLabel . ' berjalan: ' . rupiah($saldoBulan)">
                <div style="height:300px">
                    <canvas data-chart='@json($chart)'></canvas>
                </div>
            </x-admin.card>
        </div>

        <div class="col-lg-4">
            <x-admin.card title="Ringkasan {{ $bulanLabel }}" bodyClass="admin-card-body">
                <div class="d-flex justify-content-between py-2 border-bottom small">
                    <span class="text-muted">Pemasukan</span><span class="fw-semibold text-success">{{ rupiah($masukBulan) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom small">
                    <span class="text-muted">Pengeluaran</span><span class="fw-semibold text-danger">{{ rupiah($keluarBulan) }}</span>
                </div>
                <div class="d-flex justify-content-between py-2 small">
                    <span class="text-muted">Netto bulan ini</span>
                    <span class="fw-bold {{ $saldoBulan >= 0 ? 'text-success' : 'text-danger' }}">{{ rupiah($saldoBulan) }}</span>
                </div>

                @if ($trendingKeluar)
                    <hr class="my-3">
                    <div class="small fw-semibold mb-2">Pengeluaran terbesar per kategori</div>
                    @foreach ($trendingKeluar as $item)
                        <div class="d-flex justify-content-between small py-1">
                            <span class="text-truncate me-2">{{ $item['name'] }}</span>
                            <span class="text-danger fw-semibold">{{ rupiah($item['total']) }}</span>
                        </div>
                    @endforeach
                @endif
            </x-admin.card>
        </div>
    </div>

    @if ($menungguPersetujuan->isNotEmpty())
        <x-admin.card title="Menunggu persetujuan Anda" bodyClass="p-0" class="mt-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th><th>Tanggal</th><th>Kategori</th><th>Uraian</th>
                            <th class="text-end">Jumlah</th><th>Pengusul</th><th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($menungguPersetujuan as $transaction)
                            <tr>
                                <td class="small fw-semibold">{{ $transaction->code }}</td>
                                <td class="small">{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                                <td class="small">{{ $transaction->category?->name ?? '—' }}</td>
                                <td class="small">{{ Str::limit($transaction->uraian, 48) }}</td>
                                <td class="small text-end fw-semibold {{ $transaction->type === 'income' ? 'text-success' : 'text-danger' }}">
                                    {{ $transaction->type === 'income' ? '+' : '-' }}{{ rupiah((float) $transaction->amount) }}
                                </td>
                                <td class="small">{{ $transaction->submitter?->name ?? '—' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.finance.transactions.show', $transaction) }}"
                                        class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-admin.card>
    @endif

    <div class="row g-4 mt-1">
        <div class="col-md-4">
            <x-admin.card title="Anggaran & realisasi" bodyClass="admin-card-body">
                <p class="small text-muted mb-3">Bandingkan pos anggaran dengan realisasi transaksi pengeluaran.</p>
                <a href="{{ route('admin.finance.budgets') }}" class="btn btn-sm btn-primary">Lihat anggaran</a>
            </x-admin.card>
        </div>
        <div class="col-md-4">
            <x-admin.card title="Laporan berkala" bodyClass="admin-card-body">
                <p class="small text-muted mb-3">Rekap bulanan/tahunan siap diunduh PDF atau Excel.</p>
                <a href="{{ route('admin.finance.report') }}" class="btn btn-sm btn-primary">Buka laporan</a>
            </x-admin.card>
        </div>
        <div class="col-md-4">
            <x-admin.card title="Semua transaksi" bodyClass="admin-card-body">
                <p class="small text-muted mb-3">Cari, saring, dan buka bukti transaksi tersimpan privat.</p>
                <a href="{{ route('admin.finance.transactions') }}" class="btn btn-sm btn-primary">Daftar transaksi</a>
            </x-admin.card>
        </div>
    </div>
@endsection
