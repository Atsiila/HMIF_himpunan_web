@extends('layouts.admin')

@section('title', 'Inventaris Barang')
@section('page_title', 'Inventaris')

@section('content')
    <x-admin.header title="Inventaris Barang" subtitle="Daftar kepemilikan organisasi beserta stok tersedia dan kondisinya">
        @slot('actions')
            <a href="{{ route('admin.inventory.loans') }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left-right me-1"></i>Peminjaman</a>
            @permission('inventory.manage')
                <a href="{{ route('admin.inventory.items.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Barang
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-admin.stat label="Jenis Barang" :value="$totalBarang" icon="bi-box-seam" tone="primary" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Unit Tersedia" :value="$totalUnit" icon="bi-collection" tone="success" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Unit Dipinjam" :value="$unitTerpinjam" icon="bi-arrow-left-right" tone="warning" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Barang Rusak" :value="$rusak" icon="bi-exclamation-octagon" tone="danger" /></div>
    </div>

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <x-form.input name="q" label="Cari" :value="$filters['q'] ?? ''" placeholder="Kode, nama, atau lokasi" col="mb-0" />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="kategori" label="Kategori" :options="$kategoriOptions" :selected="$filters['kategori'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="kondisi" label="Kondisi" :options="$kondisiOptions" :selected="$filters['kondisi'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="departemen" label="Departemen" :options="$departmentOptions" :selected="$filters['departemen'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-2">
                <x-form.select name="tersedia" label="Ketersediaan" :options="['1' => 'Masih tersedia']" :selected="$filters['tersedia'] ?? ''" placeholder="Semua" col="mb-0" data-auto-submit />
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
                <a href="{{ route('admin.inventory.items') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card :title="$items->total() . ' jenis barang'" bodyClass="p-0">
        @if ($items->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Kategori</th>
                            <th>Stok</th>
                            <th>Kondisi</th>
                            <th>Lokasi</th>
                            <th>Departemen</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $badgeKondisi = ['baik' => 'good', 'rusak_ringan' => 'fair', 'rusak_berat' => 'broken', 'hilang' => 'lost']; @endphp
                        @foreach ($items as $item)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($item->image)
                                            <img src="{{ asset('storage/' . $item->image) }}" alt="" width="34" height="34" class="rounded object-fit-cover">
                                        @else
                                            <img src="{{ asset('images/content-placeholder.svg') }}" alt="" width="34" height="34" class="rounded object-fit-cover">
                                        @endif
                                        <div>
                                            <a href="{{ route('admin.inventory.items.show', $item) }}" class="fw-semibold text-decoration-none text-dark small">{{ $item->name }}</a>
                                            <div class="text-muted" style="font-size:.72rem">{{ $item->code }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="small">{{ ucfirst($item->category) }}</td>
                                <td class="small">
                                    <span class="fw-semibold">{{ $item->quantity }}</span> {{ $item->unit }}
                                    @if ($item->borrowed_quantity > 0)
                                        <div class="text-muted" style="font-size:.72rem">{{ $item->borrowed_quantity }} sedang dipinjam</div>
                                    @endif
                                </td>
                                <td><x-status-badge :status="$badgeKondisi[$item->condition] ?? 'fair'" :label="ucfirst(str_replace('_', ' ', $item->condition))" /></td>
                                <td class="small">{{ Str::limit((string) $item->location, 22) ?: '—' }}</td>
                                <td class="small">{{ $item->department?->name ?? '—' }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.inventory.items.show', $item) }}" class="btn btn-sm btn-light" title="Detail"><i class="bi bi-eye"></i></a>
                                    @permission('inventory.manage')
                                        <a href="{{ route('admin.inventory.items.edit', $item) }}" class="btn btn-sm btn-light" title="Ubah"><i class="bi bi-pencil"></i></a>
                                        <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.inventory.items.destroy', $item) }}" data-delete-name="barang {{ $item->name }}"><i class="bi bi-trash"></i></button>
                                    @endpermission
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $items->links() }}</div>
        @else
            <x-admin.empty icon="bi-box-seam" title="Belum ada barang tercatat" text="Tambahkan barang atau ubah filter inventaris." />
        @endif
    </x-admin.card>
@endsection
