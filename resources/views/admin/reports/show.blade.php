@extends('layouts.admin')

@php
    /** @var array $report */
    $filters = $report['filters'] ?? [];
    $statusOptions = match ($type) {
        'anggota' => ['aktif' => 'Aktif', 'cuti' => 'Cuti', 'non_aktif' => 'Non-aktif', 'alumni' => 'Alumni'],
        'program-kerja' => ['planned' => 'Direncanakan', 'running' => 'Berjalan', 'finished' => 'Selesai',
            'postponed' => 'Ditunda', 'canceled' => 'Dibatalkan'],
        'kegiatan' => ['upcoming' => 'Akan datang', 'ongoing' => 'Berlangsung', 'finished' => 'Selesai', 'canceled' => 'Dibatalkan'],
        default => [],
    };

    $yearOptions = array_combine(
        array_map('strval', range((int) now()->year - 5, (int) now()->year + 1)),
        range((int) now()->year - 5, (int) now()->year + 1)
    );

    $monthOptions = collect(\App\Support\ReportData::MONTHS)->mapWithKeys(fn ($label, $i) => [$i => $label])->all();

    $numericTypes = ['money', 'number', 'percent'];

    $exportQuery = array_merge([$type], request()->query());
@endphp

@section('title', $report['title'])
@section('page_title', 'Laporan')

@section('content')
    <x-admin.header :title="$report['title']" :subtitle="$report['subtitle']" :back="route('admin.reports.index')">
        @slot('actions')
            @permission('reports.export')
                <a class="btn btn-sm btn-danger" href="{{ route('admin.reports.pdf', $exportQuery) }}">
                    <i class="bi bi-filetype-pdf me-1"></i>Unduh PDF
                </a>
                <a class="btn btn-sm btn-success" href="{{ route('admin.reports.excel', $exportQuery) }}">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i>Unduh Excel
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    @if (count($filters))
        <x-admin.card bodyClass="p-3">
            <form method="GET" class="row g-2 align-items-end">
                @if (array_key_exists('q', $filters))
                    <div class="col-12 col-md-3">
                        <x-form.input name="q" label="Cari" :value="$filters['q']" placeholder="Nama, NIM, atau kode" col="mb-0" />
                    </div>
                @endif

                @if (array_key_exists('period_id', $filters))
                    <div class="col-6 col-md-3">
                        <x-form.select name="period_id" label="Periode" col="mb-0" data-auto-submit
                            :options="$periodOptions" :selected="$filters['period_id']" placeholder="Periode aktif" />
                    </div>
                @endif

                @if ($statusOptions && array_key_exists('status', $filters))
                    <div class="col-6 col-md-3">
                        <x-form.select name="status" label="Status" col="mb-0" data-auto-submit
                            :options="$statusOptions" :selected="$filters['status']" placeholder="Semua status" />
                    </div>
                @endif

                @if (array_key_exists('condition', $filters))
                    <div class="col-6 col-md-3">
                        <x-form.select name="condition" label="Kondisi" col="mb-0" data-auto-submit
                            :options="['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat', 'hilang' => 'Hilang']"
                            :selected="$filters['condition']" placeholder="Semua kondisi" />
                    </div>
                @endif

                @if (array_key_exists('direction', $filters))
                    <div class="col-6 col-md-3">
                        <x-form.select name="direction" label="Arah surat" col="mb-0" data-auto-submit
                            :options="['masuk' => 'Surat masuk', 'keluar' => 'Surat keluar']"
                            :selected="$filters['direction']" placeholder="Semua" />
                    </div>
                @endif

                @if (array_key_exists('type', $filters))
                    <div class="col-6 col-md-2">
                        <x-form.select name="type" label="Tipe" col="mb-0" data-auto-submit
                            :options="['income' => 'Pemasukan', 'expense' => 'Pengeluaran']"
                            :selected="$filters['type']" placeholder="Semua" />
                    </div>
                @endif

                @if (array_key_exists('year', $filters))
                    <div class="col-6 col-md-2">
                        <x-form.select name="year" label="Tahun" col="mb-0" data-auto-submit
                            :options="$yearOptions" :selected="$filters['year']" placeholder="Semua" />
                    </div>
                @endif

                @if (array_key_exists('month', $filters))
                    <div class="col-6 col-md-2">
                        <x-form.select name="month" label="Bulan" col="mb-0" data-auto-submit
                            :options="$monthOptions" :selected="$filters['month']" placeholder="Semua" />
                    </div>
                @endif

                @if (array_key_exists('batch', $filters) && ! empty($filters['batches']))
                    <div class="col-6 col-md-2">
                        <x-form.select name="batch" label="Angkatan" col="mb-0" data-auto-submit
                            :options="array_combine(array_map('strval', $filters['batches']), $filters['batches'])"
                            :selected="$filters['batch']" placeholder="Semua" />
                    </div>
                @endif

                @if (array_key_exists('event_id', $filters))
                    <div class="col-12 col-md-4">
                        <x-form.select name="event_id" label="Kegiatan" col="mb-0" data-auto-submit
                            :options="$filters['events'] ?? []" :selected="$filters['event_id']" placeholder="Semua kegiatan" />
                    </div>
                @endif

                <div class="col-12 d-flex gap-2 mt-2">
                    <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
                    <a href="{{ route('admin.reports.' . \App\Support\ReportData::TYPES[$type]['route']) }}"
                        class="btn btn-sm btn-light">Reset</a>
                </div>
            </form>
        </x-admin.card>
    @endif

    @if (count($report['meta'] ?? []))
        <div class="row g-3 my-4">
            @foreach ($report['meta'] as $item)
                <div class="col-6 col-md-4 col-xl-3">
                    <x-admin.stat :label="$item['label']" :value="$item['value']" icon="bi-info-circle" tone="navy" />
                </div>
            @endforeach
        </div>
    @endif

    <x-admin.card :title="count($report['rows']).' baris data'" bodyClass="p-0">
        @if (count($report['rows']))
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="text-muted">#</th>
                            @foreach ($report['columns'] as $column)
                                <th class="{{ in_array($column['type'] ?? 'text', $numericTypes, true) ? 'text-end' : '' }}">
                                    {{ $column['label'] }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['rows'] as $index => $row)
                            <tr>
                                <td class="small text-muted">{{ $index + 1 }}</td>
                                @foreach ($report['columns'] as $column)
                                    @php $value = $row[$column['key']] ?? null; @endphp
                                    <td class="small {{ in_array($column['type'] ?? 'text', $numericTypes, true) ? 'text-end' : '' }}">
                                        @if (($column['type'] ?? '') === 'badge')
                                            <x-status-badge :status="$value ?: ''" />
                                        @elseif (($column['type'] ?? '') === 'percent')
                                            <div class="d-inline-flex align-items-center gap-2">
                                                <div class="progress" style="height:6px;width:70px">
                                                    <div class="progress-bar bg-primary" style="width: {{ min(100, (float) $value) }}%"></div>
                                                </div>
                                                <span>{{ \App\Support\ReportData::render($column, $value) }}</span>
                                            </div>
                                        @else
                                            {{ \App\Support\ReportData::render($column, $value) }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-admin.empty icon="bi-inbox" title="Tidak ada data pada saringan ini"
                text="Ubah saringan di atas atau pastikan datanya sudah tercatat." />
        @endif
    </x-admin.card>
@endsection
