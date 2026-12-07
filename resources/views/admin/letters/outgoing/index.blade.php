@extends('layouts.admin')

@section('title', 'Surat Keluar')
@section('page_title', 'Administrasi Surat')

@section('content')
    @php
        // x-status-badge tidak mengenali tone 'secondary' (tidak ada di admin.scss),
        // jadi status berikut dipetakan ke tone yang tersedia beserta labelnya.
        $badgeStatus = ['draft' => ['upcoming', 'Draft']];
    @endphp
    <x-admin.header title="Agenda Surat Keluar" subtitle="Nomor surat dibuat otomatis oleh sistem dan terkunci setelah surat diterbitkan">
        @slot('actions')
            @permission('letters.manage')
                <a href="{{ route('admin.letters.outgoing.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Susun Surat Keluar
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <x-form.input name="q" label="Cari" :value="$filters['q'] ?? ''" placeholder="Nomor, perihal, atau tujuan surat" col="mb-0" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="kategori" label="Kategori" :options="$categories" :selected="$filters['kategori'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="status" label="Status" :options="$statuses" :selected="$filters['status'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.input name="dari" label="Tanggal dari" type="date" :value="$filters['dari'] ?? ''" col="mb-0" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.input name="sampai" label="Sampai" type="date" :value="$filters['sampai'] ?? ''" col="mb-0" />
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
                <a href="{{ route('admin.letters.outgoing') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card :title="$letters->total() . ' surat keluar'" bodyClass="p-0">
        @if ($letters->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nomor Surat</th>
                            <th>Perihal</th>
                            <th>Tujuan</th>
                            <th>Tanggal</th>
                            <th>Penanda Tangan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($letters as $letter)
                            <tr>
                                <td class="small fw-semibold">{{ $letter->letter_number }}</td>
                                <td>
                                    <a href="{{ route('admin.letters.outgoing.show', $letter) }}" class="text-decoration-none text-dark small">{{ $letter->subject }}</a>
                                    @if ($letter->file_path)
                                        <i class="bi bi-paperclip text-muted ms-1" title="Ada lampiran"></i>
                                    @endif
                                </td>
                                <td class="small">{{ Str::limit($letter->recipient, 26) }}</td>
                                <td class="small text-muted">{{ $letter->letter_date?->translatedFormat('d/m/Y') }}</td>
                                <td class="small">{{ $letter->signer?->full_name ?? '—' }}</td>
                                <td><x-status-badge :status="$badgeStatus[$letter->status][0] ?? $letter->status" :label="$badgeStatus[$letter->status][1] ?? null" /></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.letters.outgoing.print', $letter) }}" target="_blank" class="btn btn-sm btn-light" title="Cetak PDF"><i class="bi bi-printer"></i></a>
                                    <a href="{{ route('admin.letters.outgoing.show', $letter) }}" class="btn btn-sm btn-light" title="Detail"><i class="bi bi-eye"></i></a>
                                    @permission('letters.manage')
                                        <a href="{{ route('admin.letters.outgoing.edit', $letter) }}" class="btn btn-sm btn-light" title="Ubah"><i class="bi bi-pencil"></i></a>
                                        <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.letters.outgoing.destroy', $letter) }}" data-delete-name="surat {{ $letter->letter_number }}"><i class="bi bi-trash"></i></button>
                                    @endpermission
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $letters->links() }}</div>
        @else
            <x-admin.empty icon="bi-send" title="Belum ada surat keluar" text="Susun draf baru, nomor surat otomatis diberikan sistem." />
        @endif
    </x-admin.card>
@endsection
