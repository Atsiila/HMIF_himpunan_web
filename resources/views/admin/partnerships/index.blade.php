@extends('layouts.admin')

@section('title', 'Kerja Sama')
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Kerja Sama &amp; Mitra" subtitle="Kelola instansi, perusahaan, komunitas, atau media partner yang bekerja sama dengan HMIF. Otomatis tampil bergerak di beranda website bila ada data tayang.">
        @slot('actions')
            @permission('content.manage')
                <a href="{{ route('admin.partnerships.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Kerja Sama
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-admin.stat label="Total Mitra" :value="$stats['total']" icon="bi-buildings-fill" tone="navy" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Tayang di Website" :value="$stats['published']" icon="bi-broadcast" tone="success" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Draft / Disembunyikan" :value="$stats['draft']" icon="bi-eye-slash" tone="warning" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Kategori Aktif" :value="$stats['categories']" icon="bi-tags-fill" tone="info" /></div>
    </div>

    <x-admin.card title="Daftar Kerja Sama" bodyClass="p-0">
        <form method="GET" action="{{ route('admin.partnerships.index') }}" class="row g-2 p-3 pb-0 align-items-end">
            <div class="col-12 col-md-5">
                <x-form.input name="q" label="Cari Mitra" :value="request('q')" placeholder="Nama instansi, perusahaan, atau keterangan kerja sama" col="" />
            </div>
            <div class="col-6 col-md-4">
                <x-form.select name="category" label="Kategori" :options="$categories" :selected="request('category')" col="" />
            </div>
            <div class="col-6 col-md-3 d-flex gap-2 align-items-end mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="1" id="published" name="published" @checked(request('published'))>
                    <label class="form-check-label small" for="published">Sudah tayang</label>
                </div>
                <button class="btn btn-sm btn-primary ms-auto" type="submit" aria-label="Filter"><i class="bi bi-funnel"></i></button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-small text-secondary">
                        <th>Mitra Kerja Sama</th>
                        <th>Kategori</th>
                        <th>Tautan</th>
                        <th>Urutan</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($partnerships as $partnership)
                        <tr>
                            <td>
                                <div class="d-flex gap-3 align-items-center">
                                    @if ($partnership->logo_url)
                                        <img src="{{ $partnership->logo_url }}" alt="{{ $partnership->name }}" width="44" height="44" class="rounded-3 border bg-white p-1 object-fit-contain flex-shrink-0">
                                    @else
                                        <span class="d-inline-grid rounded-3 bg-primary bg-opacity-10 text-primary fw-bold flex-shrink-0" style="width:44px;height:44px;place-items:center;font-size:.85rem">
                                            {{ $partnership->initials }}
                                        </span>
                                    @endif
                                    <div>
                                        <div class="fw-semibold">{{ $partnership->name }}</div>
                                        @if ($partnership->description)
                                            <div class="small text-secondary">{{ Str::limit($partnership->description, 72) }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-soft-primary">{{ $partnership->category_label }}</span>
                            </td>
                            <td class="small">
                                @if ($partnership->website_url)
                                    <a href="{{ $partnership->website_url }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none">
                                        <i class="bi bi-box-arrow-up-right me-1"></i>{{ parse_url($partnership->website_url, PHP_URL_HOST) ?: 'Kunjungi' }}
                                    </a>
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td class="small text-secondary">{{ $partnership->sort_order }}</td>
                            <td><x-status-badge :status="$partnership->is_published ? 'published' : 'draft'" /></td>
                            <td class="text-end">
                                @permission('content.manage')
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('admin.partnerships.edit', $partnership) }}" class="btn btn-outline-secondary" title="Ubah">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <button type="button" class="btn btn-outline-danger"
                                            data-delete-url="{{ route('admin.partnerships.destroy', $partnership) }}"
                                            data-delete-name="kerja sama {{ $partnership->name }}" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                @endpermission
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-admin.empty icon="bi-buildings" title="Belum ada data kerja sama"
                                    text="Tambahkan mitra, sponsor, komunitas, atau media partner. Bagian kerja sama di website publik tidak akan muncul selama daftar ini masih kosong." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-3 py-2">{{ $partnerships->links() }}</div>
    </x-admin.card>
@endsection
