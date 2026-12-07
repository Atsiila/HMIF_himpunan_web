@extends('layouts.admin')

@section('title', 'Kategori Surat')
@section('page_title', 'Administrasi Surat')

@section('content')
    <x-admin.header title="Kategori Surat" subtitle="Kode kategori dipakai sebagai bagian akhir nomor surat keluar" back="{{ route('admin.letters.index') }}" />

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <x-admin.card :title="$categories->count() . ' kategori'" bodyClass="p-0">
                @if ($categories->count())
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Nama Kategori</th>
                                    <th>Kode</th>
                                    <th>Deskripsi</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($categories as $category)
                                    <tr>
                                        <td class="small fw-semibold">{{ $category->name }}</td>
                                        <td><code>{{ $category->code }}</code></td>
                                        <td class="small text-muted">{{ $category->description ?: '—' }}</td>
                                        <td class="text-end">
                                            <button class="btn btn-sm btn-light text-danger"
                                                data-delete-url="{{ route('admin.letters.categories.destroy', $category) }}"
                                                data-delete-name="kategori {{ $category->name }}"><i class="bi bi-trash"></i></button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-admin.empty icon="bi-tag" title="Belum ada kategori surat" text="Tambahkan kategori agar penomoran surat keluar dapat berjalan." />
                @endif
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-5">
            <x-admin.card title="Tambah Kategori" bodyClass="p-3 p-lg-4">
                <form method="POST" action="{{ route('admin.letters.categories.store') }}" data-validate>
                    @csrf
                    <x-form.input name="name" label="Nama Kategori" required placeholder="mis. Surat Keterangan (data contoh)" />
                    <x-form.input name="code" label="Kode" required placeholder="mis. SKT"
                        hint="Huruf/angka saja, maks. 20 karakter. Contoh hasil nomor: HMIF/001/XI/SKT/2026" />
                    <x-form.input name="description" label="Deskripsi" placeholder="Keterangan singkat penggunaan kategori" />
                    <button class="btn btn-primary btn-sm w-100"><i class="bi bi-plus-lg me-1"></i>Simpan Kategori</button>
                </form>

                <div class="alert alert-secondary small py-2 mt-3 mb-0" role="alert">
                    <i class="bi bi-info-circle me-1"></i>
                    Kategori yang sudah dipakai surat tidak dapat dihapus; gunakan nama baru untuk varian surat berikutnya.
                </div>
            </x-admin.card>
        </div>
    </div>
@endsection
