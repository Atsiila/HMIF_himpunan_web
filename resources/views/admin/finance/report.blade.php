@extends('layouts.admin')

@section('title', 'Laporan Keuangan')
@section('page_title', 'Keuangan')

@section('content')
    @php
        $exportQuery = array_filter(['year' => $year, 'month' => $month]);
    @endphp

    <x-admin.header title="Laporan Keuangan" :subtitle="$report['subtitle']" :back="route('admin.finance.index')">
        @slot('actions')
            <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-light">
                <i class="bi bi-file-earmark-bar-graph me-1"></i>Pusat laporan
            </a>
            @permission('reports.export')
                <a class="btn btn-sm btn-danger" href="{{ route('admin.reports.pdf', array_merge(['keuangan'], $exportQuery)) }}">
                    <i class="bi bi-filetype-pdf me-1"></i>Unduh PDF
                </a>
                <a class="btn btn-sm btn-success" href="{{ route('admin.reports.excel', array_merge(['keuangan'], $exportQuery)) }}">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i>Unduh Excel
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <x-form.select name="year" label="Tahun" col="mb-0" data-auto-submit
                    :options="array_combine(array_map('strval', $years), $years)" :selected="$year" placeholder="Semua tahun" />
            </div>
            <div class="col-6 col-md-3">
                <x-form.select name="month" label="Bulan" col="mb-0" data-auto-submit
                    :options="collect(\App\Support\ReportData::MONTHS)->mapWithKeys(fn ($l, $i) => [$i => $l])->all()"
                    :selected="$month" placeholder="Semua bulan" />
            </div>
            <div class="col-6 col-md-3">
                <x-form.select name="type" label="Tipe" col="mb-0" data-auto-submit
                    :options="['income' => 'Pemasukan', 'expense' => 'Pengeluaran']"
                    :selected="request('type')" placeholder="Semua" />
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
                <a href="{{ route('admin.finance.report') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </x-admin.card>

    <div class="row g-3 my-4">
        @foreach ($report['meta'] as $item)
            <div class="col-6 col-lg-3">
                <x-admin.stat :label="$item['label']" :value="$item['value']" icon="bi-cash-stack"
                    :tone="match(true) { str_starts_with((string) $item['label'], 'Total pemasukan') => 'success', str_starts_with((string) $item['label'], 'Total pengeluaran') => 'danger', default => 'primary' }" />
            </div>
        @endforeach
    </div>

    @if ($year)
        <div class="row g-4">
            <div class="col-lg-7">
                <x-admin.card :title="'Rekap per bulan ' . $year" bodyClass="p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead>
                                <tr><th>Bulan</th><th class="text-end">Transaksi</th><th class="text-end">Pemasukan</th>
                                    <th class="text-end">Pengeluaran</th><th class="text-end">Netto</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($rekapBulanan as $row)
                                    <tr class="{{ $month === $row['month'] ? 'table-primary' : '' }}">
                                        <td class="small">
                                            <a class="text-decoration-none" href="{{ route('admin.finance.report', $year . '-' . str_pad((string) $row['month'], 2, '0', STR_PAD_LEFT)) }}">
                                                {{ $row['label'] }}
                                            </a>
                                        </td>
                                        <td class="small text-end">{{ $row['jumlah'] }}</td>
                                        <td class="small text-end text-success">{{ rupiah($row['masuk']) }}</td>
                                        <td class="small text-end text-danger">{{ rupiah($row['keluar']) }}</td>
                                        <td class="small text-end fw-semibold">{{ rupiah($row['net']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold small">
                                    <td>Total</td>
                                    <td class="text-end">{{ array_sum(array_column($rekapBulanan, 'jumlah')) }}</td>
                                    <td class="text-end text-success">{{ rupiah(array_sum(array_column($rekapBulanan, 'masuk'))) }}</td>
                                    <td class="text-end text-danger">{{ rupiah(array_sum(array_column($rekapBulanan, 'keluar'))) }}</td>
                                    <td class="text-end">{{ rupiah(array_sum(array_column($rekapBulanan, 'net'))) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </x-admin.card>
            </div>

            <div class="col-lg-5">
                <x-admin.card title="Grafik bulanan">
                    <div style="height:320px">
                        <canvas data-chart='@json($chart)'></canvas>
                    </div>
                </x-admin.card>
            </div>
        </div>
    @endif

    <x-admin.card :title="count($report['rows']).' transaksi disetujui'" bodyClass="p-0" class="mt-4">
        @if (count($report['rows']))
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            @foreach ($report['columns'] as $column)
                                <th class="{{ in_array($column['type'] ?? 'text', ['money', 'number', 'percent'], true) ? 'text-end' : '' }}">
                                    {{ $column['label'] }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['rows'] as $row)
                            <tr>
                                @foreach ($report['columns'] as $column)
                                    <td class="small {{ in_array($column['type'] ?? 'text', ['money', 'number', 'percent'], true) ? 'text-end' : '' }}">
                                        @if (($column['type'] ?? '') === 'badge')
                                            <x-status-badge :status="$row[$column['key']] ?? ''" />
                                        @else
                                            {{ \App\Support\ReportData::render($column, $row[$column['key']] ?? null) }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-admin.empty icon="bi-receipt" title="Tidak ada transaksi pada periode ini"
                text="Ubah saringan tahun/bulan, atau catat transaksi terlebih dahulu." />
        @endif
    </x-admin.card>
@endsection
