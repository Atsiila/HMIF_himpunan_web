@extends('layouts.admin')

@section('title', $program->name)
@section('page_title', 'Program Kerja')

@section('content')
    <x-admin.header :title="$program->name" :subtitle="$program->code" back="{{ route('admin.programs.index') }}">
        @slot('actions')
            @permission('programs.manage')
                <a href="{{ route('admin.programs.edit', $program) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil me-1"></i>Ubah</a>
                <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.programs.destroy', $program) }}" data-delete-name="{{ $program->name }}"><i class="bi bi-trash me-1"></i>Hapus</button>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3">
        {{-- Ringkasan --}}
        <div class="col-12 col-lg-8">
            <x-admin.card title="Informasi Program" bodyClass="p-3 p-lg-4">
                @if ($program->image)
                    <img src="{{ asset('storage/' . $program->image) }}" class="img-fluid rounded mb-3" style="max-height:240px;object-fit:cover" alt="">
                @endif
                <dl class="row small mb-0">
                    <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><x-status-badge :status="$program->status" /></dd>
                    <dt class="col-sm-4">Departemen</dt><dd class="col-sm-8">{{ $program->department?->name ?? '—' }}</dd>
                    <dt class="col-sm-4">Divisi</dt><dd class="col-sm-8">{{ $program->division?->name ?? '—' }}</dd>
                    <dt class="col-sm-4">Penanggung Jawab</dt><dd class="col-sm-8">{{ $program->pic?->full_name ?? '—' }}</dd>
                    <dt class="col-sm-4">Periode</dt><dd class="col-sm-8">{{ $program->period?->name ?? '—' }}</dd>
                    <dt class="col-sm-4">Rentang Waktu</dt>
                    <dd class="col-sm-8">
                        {{ $program->start_date ? $program->start_date->translatedFormat('d M Y') : '—' }}
                        – {{ $program->end_date ? $program->end_date->translatedFormat('d M Y') : '—' }}
                    </dd>
                    <dt class="col-sm-4">Publikasi</dt><dd class="col-sm-8">{{ $program->is_published ? 'Tayang di website' : 'Tidak dipublikasikan' }}</dd>
                </dl>
                @if ($program->description)
                    <hr><p class="mb-1">{{ $program->description }}</p>
                @endif
                @if ($program->targets)
                    <div class="alert alert-light border small mb-0"><strong>Target:</strong> {{ $program->targets }}</div>
                @endif
            </x-admin.card>

            {{-- Realisasi anggaran --}}
            <x-admin.card title="Realisasi Anggaran">
                <div class="row text-center g-2 mb-3">
                    <div class="col-4"><div class="tile-label">Anggaran</div><div class="fw-bold">{{ rupiah($program->budget) }}</div></div>
                    <div class="col-4"><div class="tile-label">Realisasi</div><div class="fw-bold text-success">{{ rupiah($realizationTotal) }}</div></div>
                    <div class="col-4"><div class="tile-label">Sisa</div><div class="fw-bold">{{ rupiah(max(0, (float) $program->budget - $realizationTotal)) }}</div></div>
                </div>

                @if ($budgets->count())
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Pos Anggaran</th><th class="text-end">Alokasi</th><th class="text-end">Terealisasi</th></tr></thead>
                            <tbody>
                                @foreach ($budgets as $budget)
                                    <tr>
                                        <td>{{ $budget->name }}</td>
                                        <td class="text-end">{{ rupiah($budget->amount) }}</td>
                                        <td class="text-end">{{ rupiah($budget->realized) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted small mb-0">Belum ada pos anggaran terkait program ini.</p>
                @endif

                @if ($transactions->count())
                    <div class="mt-3">
                        <div class="small fw-semibold mb-1">Transaksi pengeluaran (disetujui)</div>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Tanggal</th><th>Uraian</th><th class="text-end">Nominal</th></tr></thead>
                                <tbody>
                                    @foreach ($transactions as $t)
                                        <tr><td>{{ $t->transaction_date->format('d/m/Y') }}</td><td>{{ $t->description }}</td><td class="text-end">{{ rupiah($t->amount) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </x-admin.card>

            {{-- Dokumen --}}
            <x-admin.card title="Dokumen Program" :actions="$program->documents->count() . ' berkas'">
                @permission('programs.manage')
                    <form method="POST" action="{{ route('admin.programs.documents.store', $program) }}" enctype="multipart/form-data" class="row g-2 align-items-end mb-3">
                        @csrf
                        <div class="col-12 col-md-4"><x-form.input name="name" label="Nama Dokumen" placeholder="Opsional" col="mb-0" /></div>
                        <div class="col-12 col-md-5"><x-form.file name="file" label="Berkas" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx" required col="mb-0" hint="Maks 5MB. Tersimpan aman (internal)." /></div>
                        <div class="col-12 col-md-3"><button class="btn btn-primary btn-sm w-100"><i class="bi bi-upload me-1"></i>Unggah</button></div>
                    </form>
                @endpermission

                @if ($program->documents->count())
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Nama</th><th>Ukuran</th><th>Mime</th><th class="text-end">Aksi</th></tr></thead>
                            <tbody>
                                @foreach ($program->documents as $document)
                                    <tr>
                                        <td><i class="bi bi-file-earmark-text me-1"></i>{{ $document->name }}</td>
                                        <td class="small">{{ number_format($document->size / 1024, 1) }} KB</td>
                                        <td class="small text-muted">{{ $document->mime_type }}</td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-light" href="{{ route('admin.programs.documents.download', $document) }}"><i class="bi bi-download"></i></a>
                                            @permission('programs.manage')
                                                <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.programs.documents.destroy', $document) }}" data-delete-name="dokumen {{ $document->name }}"><i class="bi bi-trash"></i></button>
                                            @endpermission
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted small mt-2 mb-0"><i class="bi bi-lock me-1"></i>Dokumen internal — berkas disimpan di penyimpanan privat dan hanya bisa diunduh pengguna berizin.</p>
                @else
                    <x-admin.empty icon="bi-folder2" title="Belum ada dokumen" />
                @endif
            </x-admin.card>
        </div>

        {{-- Sidebar: progres & laporan --}}
        <div class="col-12 col-lg-4">
            <x-admin.card title="Progres">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="h3 mb-0">{{ $program->progress }}%</span>
                    <x-status-badge :status="$program->status" />
                </div>
                <div class="progress mb-3" style="height:10px">
                    <div class="progress-bar bg-primary" style="width: {{ $program->progress }}%"></div>
                </div>

                @permission('programs.manage')
                    <form method="POST" action="{{ route('admin.programs.progress', $program) }}">
                        @csrf
                        @method('PATCH')
                        <x-form.input name="progress" label="Perbarui Progres (%)" type="number" min="0" max="100" :value="$program->progress" required col="mb-2" />
                        <x-form.textarea name="progress_note" label="Catatan Progres" rows="2" placeholder="Contoh: koordinasi dengan mitra 70%" col="mb-2" />
                        <button class="btn btn-sm btn-primary w-100"><i class="bi bi-arrow-repeat me-1"></i>Simpan Progres</button>
                    </form>
                @endpermission
            </x-admin.card>

            <x-admin.card title="Laporan Akhir" :actions="$program->reports->count() . ' laporan'">
                @permission('programs.report')
                    <button class="btn btn-sm btn-outline-primary w-100 mb-3" data-bs-toggle="collapse" data-bs-target="#reportForm"><i class="bi bi-plus-lg me-1"></i>Buat Laporan</button>
                    <div class="collapse" id="reportForm">
                        <form method="POST" action="{{ route('admin.programs.reports.store', $program) }}" enctype="multipart/form-data">
                            @csrf
                            <x-form.input name="title" label="Judul Laporan" required col="mb-2" />
                            <x-form.textarea name="content" label="Narasi" rows="4" col="mb-2" />
                            <x-form.file name="file" label="Lampiran" accept=".pdf,.doc,.docx" col="mb-2" hint="Opsional" />
                            <button class="btn btn-sm btn-primary w-100">Simpan Laporan</button>
                        </form>
                    </div>
                @endpermission

                @forelse ($program->reports as $report)
                    <div class="border rounded p-2 mb-2">
                        <div class="d-flex justify-content-between align-items-start">
                            <strong class="small">{{ $report->title }}</strong>
                            @permission('programs.report')
                                <button class="btn btn-sm btn-light text-danger p-0 px-1" data-delete-url="{{ route('admin.programs.reports.destroy', $report) }}" data-delete-name="laporan {{ $report->title }}"><i class="bi bi-trash"></i></button>
                            @endpermission
                        </div>
                        @if ($report->content)
                            <p class="small text-muted mb-1 mt-1">{{ Str::limit($report->content, 160) }}</p>
                        @endif
                        <div class="text-muted" style="font-size:.72rem">
                            {{ $report->author?->name ?? '—' }} · {{ $report->created_at->translatedFormat('d M Y') }}
                            @if ($report->file_path)
                                <a class="ms-1" href="{{ route('admin.programs.reports.download', $report) }}"><i class="bi bi-paperclip"></i> Unduh lampiran</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <x-admin.empty icon="bi-file-earmark-text" title="Belum ada laporan" />
                @endforelse
            </x-admin.card>

            <x-admin.card title="Keterkaitan">
                <div class="small d-flex justify-content-between border-bottom py-1"><span>Tugas</span><span class="fw-semibold">{{ $program->tasks->count() }}</span></div>
                <div class="small d-flex justify-content-between py-1"><span>Kegiatan</span><span class="fw-semibold">{{ $program->events->count() }}</span></div>
            </x-admin.card>
        </div>
    </div>
@endsection
