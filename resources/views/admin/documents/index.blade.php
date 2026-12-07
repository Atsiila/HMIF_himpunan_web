@extends('layouts.admin')

@section('title', 'Arsip Dokumen')
@section('page_title', 'Administrasi Surat')

@section('content')
    <x-admin.header title="Arsip Digital Dokumen" subtitle="Berkas organisasi tersimpan di penyimpanan internal, bukan URL publik">
        @slot('actions')
            <a href="{{ route('admin.letters.index') }}" class="btn btn-sm btn-light"><i class="bi bi-envelope-paper me-1"></i>Agenda Surat</a>
            @permission('letters.manage')
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#unggahDokumen">
                    <i class="bi bi-upload me-1"></i>Unggah Dokumen
                </button>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-admin.stat label="Total Dokumen" :value="$totalDokumen" icon="bi-folder2-open" tone="primary" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Boleh Tayang di Website" :value="$totalPublik" icon="bi-globe" tone="success" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Dokumen Internal" :value="$totalInternal" icon="bi-shield-lock" tone="navy" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Ukuran Tersimpan" :value="number_format($ukuranTotal / 1048576, 2) . ' MB'" icon="bi-hdd" tone="info" /></div>
    </div>

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <x-form.input name="q" label="Cari nama dokumen" :value="$filters['q'] ?? ''" placeholder="mis. panduan organisasi" col="mb-0" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="kategori" label="Kategori" :options="$kategoriOptions" :selected="$filters['kategori'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="departemen" label="Departemen" :options="$departmentOptions" :selected="$filters['departemen'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="periode" label="Periode" :options="$periodOptions" :selected="$filters['periode'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="publik" label="Sifat" :options="['1' => 'Publik', '0' => 'Internal']" :selected="$filters['publik'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
                <a href="{{ route('admin.documents.index') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card :title="$documents->total() . ' dokumen'" bodyClass="p-0">
        @if ($documents->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama Dokumen</th>
                            <th>Kategori</th>
                            <th>Departemen</th>
                            <th>Periode</th>
                            <th>Sifat</th>
                            <th>Ukuran</th>
                            <th>Diunggah</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($documents as $document)
                            <tr>
                                <td>
                                    <div class="small fw-semibold text-dark"><i class="bi bi-file-earmark me-1"></i>{{ $document->name }}</div>
                                    <div class="text-muted" style="font-size:.72rem">{{ $document->mime_type ?: 'tipe tidak dicatat' }}</div>
                                </td>
                                <td class="small">{{ ucfirst($document->category) }}</td>
                                <td class="small">{{ $document->department?->name ?? '—' }}</td>
                                <td class="small">{{ $document->period?->name ?? '—' }}</td>
                                <td>
                                    @if ($document->is_public)
                                        <span class="badge badge-soft-success">Publik</span>
                                    @else
                                        <span class="badge badge-soft-warning">Internal</span>
                                    @endif
                                </td>
                                <td class="small text-muted">{{ number_format($document->size / 1024, 1) }} KB</td>
                                <td class="small text-muted">
                                    {{ $document->created_at->translatedFormat('d M Y') }}
                                    <div style="font-size:.72rem">oleh {{ $document->uploader?->name ?? '—' }}</div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.documents.download', $document) }}" class="btn btn-sm btn-light" title="Unduh"><i class="bi bi-download"></i></a>
                                    @permission('letters.manage')
                                        <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.documents.destroy', $document) }}" data-delete-name="dokumen {{ $document->name }}"><i class="bi bi-trash"></i></button>
                                    @endpermission
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $documents->links() }}</div>
        @else
            <x-admin.empty icon="bi-folder2-open" title="Arsip masih kosong" text="Unggah dokumen pertama atau ubah filter pencarian." />
        @endif
    </x-admin.card>

    @permission('letters.manage')
        <div class="modal fade" id="unggahDokumen" tabindex="-1" aria-hidden="true" aria-labelledby="unggahDokumenLabel">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <form method="POST" action="{{ route('admin.documents.store') }}" enctype="multipart/form-data" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="unggahDokumenLabel">Unggah Dokumen Arsip</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <x-form.input name="name" label="Nama Dokumen" required placeholder="mis. Panduan Organisasi (data contoh)" />
                            </div>
                            <div class="col-12 col-md-6">
                                <x-form.select name="category" label="Kategori" :options="$kategoriOptions" selected="umum" required placeholder="false" />
                            </div>
                            <div class="col-12 col-md-6">
                                <x-form.select name="department_id" label="Departemen" :options="$departmentOptions" placeholder="Tanpa departemen" />
                            </div>
                            <div class="col-12 col-md-6">
                                <x-form.select name="management_period_id" label="Periode Kepengurusan" :options="$periodOptions"
                                    :selected="$activePeriod?->id" placeholder="Periode aktif" hint="Menandai kepemilikan data periode." />
                            </div>
                            <div class="col-12 col-md-6">
                                <x-form.file name="file" label="Berkas" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                                    hint="PDF/Office, maksimal 5 MB." />
                            </div>
                            <div class="col-12">
                                <x-form.switch name="is_public" label="Sifat dokumen" text="Boleh ditampilkan pada website publik" :checked="false" />
                                <div class="form-text small">
                                    Centang hanya bila dokumen boleh dibaca publik. Dokumen internal tetap dapat diunduh dari daftar ini oleh pemegang hak kelola dokumen.
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Tutup</button>
                        <button class="btn btn-sm btn-primary"><i class="bi bi-upload me-1"></i>Unggah &amp; Arsipkan</button>
                    </div>
                </form>
            </div>
        </div>
    @endpermission
@endsection
