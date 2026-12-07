@extends('layouts.admin')

@section('title', 'Surat Keluar ' . $letter->letter_number)
@section('page_title', 'Administrasi Surat')

@section('content')
    @php
        // x-status-badge tidak mengenali tone 'secondary' (tidak ada di admin.scss),
        // jadi status berikut dipetakan ke tone yang tersedia beserta labelnya.
        $badgeStatus = ['draft' => ['upcoming', 'Draft'], 'processed' => ['in_progress', 'Diproses']];
    @endphp
    <x-admin.header :title="$letter->subject" :subtitle="'Ditujukan kepada ' . $letter->recipient" back="{{ route('admin.letters.outgoing') }}">
        @slot('actions')
            <a href="{{ route('admin.letters.outgoing.print', $letter) }}" target="_blank" class="btn btn-sm btn-primary">
                <i class="bi bi-printer me-1"></i>Cetak / Pratinjau PDF
            </a>
            @if ($letter->file_path)
                <a href="{{ route('admin.letters.outgoing.show', ['letter' => $letter, 'unduh' => 1]) }}" class="btn btn-sm btn-light">
                    <i class="bi bi-download me-1"></i>Lampiran
                </a>
            @endif
            @permission('letters.manage')
                <a href="{{ route('admin.letters.outgoing.edit', $letter) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil me-1"></i>Ubah</a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-admin.card title="Naskah Surat" bodyClass="p-3 p-lg-4">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-status-badge :status="$badgeStatus[$letter->status][0] ?? $letter->status" :label="$badgeStatus[$letter->status][1] ?? null" />
                    @if ($letter->category)
                        <span class="badge badge-soft-info">{{ $letter->category->name }}</span>
                    @endif
                    <span class="badge badge-soft-primary"><i class="bi bi-hash me-1"></i>{{ $letter->letter_number }}</span>
                </div>

                <dl class="row small mb-3">
                    <dt class="col-sm-3">Tujuan</dt><dd class="col-sm-9">{{ $letter->recipient }}</dd>
                    <dt class="col-sm-3">Tanggal surat</dt><dd class="col-sm-9">{{ $letter->letter_date?->translatedFormat('d F Y') }}</dd>
                    <dt class="col-sm-3">Penanda tangan</dt>
                    <dd class="col-sm-9">
                        {{ $letter->signer?->full_name ?? 'Belum ditentukan' }}
                        @if ($signerJabatan)
                            <span class="text-muted">— {{ $signerJabatan }}</span>
                        @endif
                    </dd>
                    <dt class="col-sm-3">Program terkait</dt><dd class="col-sm-9">{{ $letter->program?->name ?? '—' }}</dd>
                    <dt class="col-sm-3">Dibuat oleh</dt><dd class="col-sm-9">{{ $letter->creator?->name ?? '—' }}</dd>
                </dl>

                <div class="border-top pt-3">
                    @if ($letter->body)
                        <div>{!! nl2br(e($letter->body)) !!}</div>
                    @else
                        <x-admin.empty icon="bi-file-earmark-text" title="Isi surat masih kosong" text="Buka halaman Ubah untuk menulis naskah surat." />
                    @endif
                </div>
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-4">
            <x-admin.card title="Status Surat" bodyClass="p-3 p-lg-4">
                @permission('letters.manage')
                    <form method="POST" action="{{ route('admin.letters.outgoing.status', $letter) }}">
                        @csrf
                        @method('PATCH')
                        <x-form.select name="status" label="Ubah status" :options="$statuses" :selected="$letter->status" placeholder="false"
                            hint="Setelah keluar dari status draft, nomor surat tidak dapat diubah lagi." />
                        <button class="btn btn-sm btn-primary w-100"><i class="bi bi-check2 me-1"></i>Simpan Status</button>
                    </form>
                    @if (in_array($letter->status, ['draft', 'pending'], true))
                        <div class="small text-muted mt-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Surat dapat disetujui/dikirim hanya bila penanda tangan sudah ditetapkan melalui halaman Ubah.
                        </div>
                    @endif
                @else
                    <p class="small text-muted mb-0">Perubahan status surat hanya dapat dilakukan pemegang hak <em>Kelola surat masuk/keluar</em>.</p>
                @endpermission
            </x-admin.card>

            <x-admin.card title="Kategori &amp; Penomoran" bodyClass="p-3 p-lg-4">
                <div class="small">
                    <div class="mb-2"><span class="text-muted">Kategori:</span> {{ $letter->category?->name ?? '—' }} ({{ $letter->category?->code ?? '—' }})</div>
                    <div class="mb-2"><span class="text-muted">Nomor:</span> <code>{{ $letter->letter_number }}</code></div>
                    <div class="text-muted" style="font-size:.75rem">
                        Nomor dihasilkan oleh layanan penomoran surat dan dijamin unik untuk setiap kategori per tahun.
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card title="Jejak Surat" bodyClass="p-3 p-lg-4">
                <ul class="list-unstyled small mb-0">
                    <li class="mb-2"><i class="bi bi-plus-circle text-primary me-1"></i>Dibuat {{ $letter->created_at->translatedFormat('d M Y H:i') }}</li>
                    <li class="mb-2"><i class="bi bi-pencil text-secondary me-1"></i>Diubah terakhir {{ $letter->updated_at->translatedFormat('d M Y H:i') }}</li>
                    <li><i class="bi bi-paperclip text-secondary me-1"></i>{{ $letter->file_path ? 'Lampiran tersimpan (internal)' : 'Tanpa lampiran' }}</li>
                </ul>
            </x-admin.card>
        </div>
    </div>
@endsection
