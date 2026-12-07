@extends('layouts.admin')

@section('title', 'Surat Masuk')
@section('page_title', 'Administrasi Surat')

@section('content')
    <x-admin.header title="Agenda Surat Masuk" subtitle="Seluruh surat yang diterima organisasi beserta disposisinya">
        @slot('actions')
            @permission('letters.manage')
                <a href="{{ route('admin.letters.incoming.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Catat Surat Masuk
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <x-form.input name="q" label="Cari" :value="$filters['q'] ?? ''" placeholder="Nomor, referensi, perihal, atau pengirim" col="mb-0" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="kategori" label="Kategori" :options="$categories" :selected="$filters['kategori'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="status" label="Status" :options="['new' => 'Baru', 'disposed' => 'Didisposisi', 'archived' => 'Diarsipkan']" :selected="$filters['status'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.input name="dari" label="Diterima dari" type="date" :value="$filters['dari'] ?? ''" col="mb-0" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.input name="sampai" label="Sampai" type="date" :value="$filters['sampai'] ?? ''" col="mb-0" />
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
                <a href="{{ route('admin.letters.incoming') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card :title="$letters->total() . ' surat masuk'" bodyClass="p-0">
        @if ($letters->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nomor Surat</th>
                            <th>Perihal</th>
                            <th>Asal</th>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($letters as $letter)
                            <tr>
                                <td class="small text-muted">{{ $letter->received_date?->translatedFormat('d/m/Y') }}</td>
                                <td class="small">
                                    <span class="fw-semibold">{{ $letter->letter_number }}</span>
                                    @if ($letter->reference_number)
                                        <div class="text-muted" style="font-size:.72rem">Ref: {{ $letter->reference_number }}</div>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('admin.letters.incoming.show', $letter) }}" class="text-decoration-none text-dark small">{{ $letter->subject }}</a>
                                    @if ($letter->file_path)
                                        <i class="bi bi-paperclip text-muted ms-1" title="Ada lampiran"></i>
                                    @endif
                                </td>
                                <td class="small">{{ Str::limit($letter->sender, 26) }}</td>
                                <td class="small">{{ $letter->category?->name ?? '—' }}</td>
                                <td>
                                    <x-status-badge :status="$letter->status" />
                                    @if ($letter->dispositions_count ?? false)
                                        <span class="badge badge-soft-info ms-1">{{ $letter->dispositions_count }}</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.letters.incoming.show', $letter) }}" class="btn btn-sm btn-light" title="Detail"><i class="bi bi-eye"></i></a>
                                    @permission('letters.manage')
                                        <a href="{{ route('admin.letters.incoming.edit', $letter) }}" class="btn btn-sm btn-light" title="Ubah"><i class="bi bi-pencil"></i></a>
                                        <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.letters.incoming.destroy', $letter) }}" data-delete-name="surat {{ $letter->letter_number }}"><i class="bi bi-trash"></i></button>
                                    @endpermission
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $letters->links() }}</div>
        @else
            <x-admin.empty icon="bi-envelope" title="Belum ada surat masuk" text="Coba ubah kata kunci filter, atau catat surat masuk baru." />
        @endif
    </x-admin.card>
@endsection
