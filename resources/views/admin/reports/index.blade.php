@extends('layouts.admin')

@section('title', 'Pusat Laporan')
@section('page_title', 'Laporan')

@section('content')
    <x-admin.header title="Pusat Laporan"
        :subtitle="'Layar laporan memakai sumber data yang sama dengan berkas PDF & Excel' . ($period ? ' • periode aktif: ' . $period->name : '')">
        @slot('actions')
            @permission('finance.view')
                <a href="{{ route('admin.finance.report') }}" class="btn btn-sm btn-light">
                    <i class="bi bi-wallet2 me-1"></i>Laporan keuangan berkala
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    @if (! $canExport)
        <div class="alert alert-light border small">
            <i class="bi bi-info-circle me-1"></i>
            Anda dapat melihat laporan, tetapi tombol unduh PDF/Excel hanya tampil bagi pemegang permission
            <code>reports.export</code>.
        </div>
    @endif

    <div class="row g-4">
        @foreach ($cards as $card)
            <div class="col-md-6 col-xl-4">
                <div class="admin-card h-100">
                    <div class="admin-card-body d-flex flex-column">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="tile-icon d-inline-flex" style="width:38px;height:38px;font-size:1rem">
                                <i class="bi {{ $card['icon'] }}"></i>
                            </span>
                            <div class="fw-semibold">{{ $card['title'] }}</div>
                        </div>
                        <p class="small text-muted flex-grow-1">
                            Data dapat disaring lewat formulir di layar laporan, lalu diunduh bila diperlukan.
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route($card['route']) }}" class="btn btn-sm btn-primary">
                                <i class="bi bi-eye me-1"></i>Buka laporan
                            </a>
                            @if ($card['can_export'])
                                <a href="{{ route('admin.reports.pdf', $card['slug']) }}" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-filetype-pdf"></i>
                                </a>
                                <a href="{{ route('admin.reports.excel', $card['slug']) }}" class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-file-earmark-spreadsheet"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4 mt-2">
        <div class="col-lg-6">
            <x-admin.card title="Catatan hak akses">
                <ul class="small text-muted mb-0 ps-3">
                    <li>Laporan keuangan hanya tersedia bagi pemegang <code>finance.view</code>.</li>
                    <li>Ekspor PDF/Excel memerlukan <code>reports.export</code>.</li>
                    <li>Setiap berkas ekspor diberi cap waktu dan nama pengguna yang mengunduh.</li>
                </ul>
            </x-admin.card>
        </div>
        <div class="col-lg-6">
            <x-admin.card title="Format berkas">
                <ul class="small text-muted mb-0 ps-3">
                    <li>PDF: A4 landscape, kop surat HMIF dari pengaturan situs, tabel + tanda tangan.</li>
                    <li>Excel: xlsx satu sheet, baris pertama judul kolom, ringkasan di bawah tabel.</li>
                </ul>
            </x-admin.card>
        </div>
    </div>
@endsection
