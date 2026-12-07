@extends('layouts.admin')

@section('title', 'Kategori Keuangan')
@section('page_title', 'Keuangan')

@section('content')
    <x-admin.header title="Kategori Keuangan" subtitle="Kategori pemasukan dan pengeluaran"
        :back="route('admin.finance.index')" />

    <div class="row g-4">
        <div class="col-lg-4">
            @permission('finance.manage')
                <x-admin.card title="Tambah kategori">
                    <form action="{{ route('admin.finance.categories.store') }}" method="POST" data-validate>
                        @csrf
                        <x-form.input name="name" label="Nama kategori" required placeholder="Mis. Iuran anggota" />
                        <x-form.input name="code" label="Kode" required placeholder="Mis. IUR" hint="Huruf/angka, maks 20 karakter." />
                        <x-form.select name="type" label="Tipe" :options="['income' => 'Pemasukan', 'expense' => 'Pengeluaran']"
                            placeholder="false" required />
                        <x-form.switch name="is_active" label="Status" text="Kategori aktif (bisa dipilih saat mencatat transaksi)" :checked="true" />
                        <button class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Simpan kategori</button>
                    </form>
                </x-admin.card>
            @elsepermission
                <x-admin.card title="Hanya baca">
                    <p class="small text-muted mb-0">Anda dapat melihat kategori, tetapi penambahannya memerlukan
                        permission <code>finance.manage</code>.</p>
                </x-admin.card>
            @endpermission
        </div>

        <div class="col-lg-8">
            <x-admin.card :title="$categories->count().' kategori • '.number_format($totalTransaksi).' transaksi'" bodyClass="p-0">
                @if ($categories->count())
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Kode</th><th>Nama</th><th>Tipe</th><th>Transaksi</th><th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($categories as $category)
                                    <tr>
                                        <td class="small fw-semibold">{{ $category->code }}</td>
                                        <td class="small">{{ $category->name }}</td>
                                        <td><x-status-badge :status="$category->type" /></td>
                                        <td class="small">{{ number_format($category->transactions_count) }}</td>
                                        <td><x-status-badge :status="$category->is_active ? 'aktif' : 'non_aktif'" /></td>
                                        <td class="text-end">
                                            @permission('finance.manage')
                                                @if ($category->transactions_count === 0)
                                                    <button class="btn btn-sm btn-outline-danger"
                                                        data-delete-url="{{ route('admin.finance.categories.destroy', $category) }}"
                                                        data-delete-name="kategori {{ $category->name }}" title="Hapus">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                @else
                                                    <span class="small text-muted" title="Masih dipakai transaksi">
                                                        <i class="bi bi-lock"></i> terpakai
                                                    </span>
                                                @endif
                                            @endpermission
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-admin.empty icon="bi-tags" title="Belum ada kategori" text="Tambahkan kategori pertama lewat formulir di kiri." />
                @endif
            </x-admin.card>
        </div>
    </div>
@endsection
