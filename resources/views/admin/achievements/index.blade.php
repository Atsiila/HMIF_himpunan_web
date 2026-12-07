@extends('layouts.admin')

@section('title', 'Prestasi')
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Prestasi Anggota" subtitle="Pencapaian yang ditampilkan pada halaman prestasi website publik.">
        @slot('actions')
            @permission('content.manage')
                <a href="{{ route('admin.achievements.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Catat Prestasi
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-admin.stat label="Total Prestasi" :value="$stats['total']" icon="bi-trophy-fill" tone="navy" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Tingkat Nasional" :value="$stats['nasional']" icon="bi-globe-asia-australia" tone="primary" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Tingkat Internasional" :value="$stats['internasional']" icon="bi-broadcast" tone="success" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Tahun Berjalan" :value="$stats['year']" icon="bi-calendar3" tone="info" /></div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <x-admin.card title="Daftar Prestasi" bodyClass="p-0">
                <form method="GET" action="{{ route('admin.achievements.index') }}" class="row g-2 p-3 pb-0 align-items-end">
                    <div class="col-12 col-md-4">
                        <x-form.input name="q" label="Cari" :value="request('q')" placeholder="Judul prestasi atau penyelenggara" col="" />
                    </div>
                    <div class="col-6 col-md-3">
                        <x-form.select name="level" label="Tingkat" :options="$levels" :selected="request('level')" col="" />
                    </div>
                    <div class="col-6 col-md-3">
                        <x-form.select name="category" label="Kategori" :options="$categories" :selected="request('category')" col="" />
                    </div>
                    <div class="col-12 col-md-2 d-flex gap-2 align-items-end mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="published" name="published" @checked(request('published'))>
                            <label class="form-check-label small" for="published">Sudah tayang</label>
                        </div>
                        <button class="btn btn-sm btn-primary ms-auto" type="submit"><i class="bi bi-funnel"></i></button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-small text-secondary">
                                <th>Prestasi</th>
                                <th>Penyelenggara</th>
                                <th>Tingkat</th>
                                <th>Kategori</th>
                                <th>Pemilik</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($achievements as $achievement)
                                <tr>
                                    <td>
                                        <div class="d-flex gap-2 align-items-center">
                                            @if ($achievement->image)
                                                <img src="{{ asset('storage/'.$achievement->image) }}" alt="" width="46" height="34" class="rounded object-fit-cover">
                                            @endif
                                            <div>
                                                <div class="fw-semibold">{{ $achievement->title }}</div>
                                                <div class="small text-secondary">{{ Str::limit($achievement->description, 60) }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small">{{ $achievement->organizer ?? '—' }}</td>
                                    <td>
                                        <span class="badge badge-soft-{{ $achievement->level === 'internasional' ? 'success' : ($achievement->level === 'nasional' ? 'primary' : 'info') }}">
                                            {{ $levels[$achievement->level] ?? $achievement->level }}
                                        </span>
                                    </td>
                                    <td class="small">{{ $categories[$achievement->category] ?? $achievement->category }}</td>
                                    <td class="small">
                                        {{ $achievement->member?->full_name ?? '—' }}
                                        @if ($achievement->department)
                                            <div class="text-secondary">{{ $achievement->department->name }}</div>
                                        @endif
                                    </td>
                                    <td class="small">{{ $achievement->achieved_at->format('d/m/Y') }}</td>
                                    <td><x-status-badge :status="$achievement->is_published ? 'published' : 'draft'" /></td>
                                    <td class="text-end">
                                        @permission('content.manage')
                                            <div class="btn-group btn-group-sm">
                                                <a href="{{ route('admin.achievements.edit', $achievement) }}" class="btn btn-outline-secondary" title="Ubah">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <button type="button" class="btn btn-outline-danger"
                                                    data-delete-url="{{ route('admin.achievements.destroy', $achievement) }}"
                                                    data-delete-name="prestasi ini" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        @endpermission
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <x-admin.empty icon="bi-trophy" title="Belum ada prestasi"
                                            text="Catat pencapaian anggota agar otomatis tampil di halaman publik." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-3 py-2">{{ $achievements->links() }}</div>
            </x-admin.card>
        </div>

        <div class="col-12 col-xl-4">
            <x-admin.card title="Kategori Prestasi">
                <ul class="list-unstyled mb-3">
                    @forelse ($categoryRows as $category)
                        <li class="border-bottom py-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="rounded-circle flex-shrink-0" style="width:10px;height:10px;background:{{ $category->color }}"></span>
                                <span class="small fw-semibold">{{ $category->name }}</span>
                                <span class="small text-secondary ms-auto">{{ $category->used_by }} prestasi</span>
                                @permission('content.manage')
                                    <button type="button" class="btn btn-sm btn-link p-0 text-secondary" data-bs-toggle="collapse"
                                        data-bs-target="#category-{{ $category->id }}" aria-expanded="false"
                                        aria-controls="category-{{ $category->id }}" title="Ubah nama dan warna">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    @if ($category->used_by > 0)
                                        <i class="bi bi-lock small text-secondary opacity-50" title="Masih dipakai prestasi, tidak dapat dihapus"></i>
                                    @else
                                        <button type="button" class="btn btn-sm btn-link p-0 text-danger"
                                            data-delete-url="{{ route('admin.achievements.categories.destroy', $category) }}"
                                            data-delete-name="kategori {{ $category->name }}" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                @endpermission
                            </div>

                            @permission('content.manage')
                                {{-- Id dibuat unik per baris; nama field tetap name/color agar aturan validasi controller terpakai. --}}
                                <div class="collapse mt-2" id="category-{{ $category->id }}">
                                    <form method="POST" action="{{ route('admin.achievements.categories.update', $category) }}" class="row g-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-12">
                                            <label for="category-name-{{ $category->id }}" class="form-label small fw-semibold">
                                                Nama Kategori<span class="text-danger"> *</span>
                                            </label>
                                            <input type="text" id="category-name-{{ $category->id }}" name="name" required
                                                value="{{ $category->name }}" class="form-control">
                                        </div>
                                        <div class="col-8">
                                            <label for="category-color-{{ $category->id }}" class="form-label small fw-semibold">
                                                Warna Label<span class="text-danger"> *</span>
                                            </label>
                                            <input type="color" id="category-color-{{ $category->id }}" name="color" required
                                                value="{{ $category->color }}" class="form-control form-control-color">
                                        </div>
                                        <div class="col-4 d-flex align-items-end">
                                            <button class="btn btn-sm btn-primary w-100" type="submit">Simpan</button>
                                        </div>
                                    </form>
                                </div>
                            @endpermission
                        </li>
                    @empty
                        <li class="small text-secondary">Belum ada kategori. Buat satu di bawah ini.</li>
                    @endforelse
                </ul>

                @permission('content.manage')
                    <form method="POST" action="{{ route('admin.achievements.categories.store') }}" class="row g-2">
                        @csrf
                        <div class="col-12">
                            <x-form.input name="name" label="Nama Kategori Baru" required placeholder="Contoh: Lomba Debat" col="" />
                        </div>
                        <div class="col-8">
                            <x-form.input name="color" label="Warna Label" type="color" value="#2f81fd" required col="" />
                        </div>
                        <div class="col-4 d-flex align-items-end">
                            <button class="btn btn-sm btn-primary w-100" type="submit"><i class="bi bi-plus-lg"></i> Tambah</button>
                        </div>
                    </form>
                    <p class="small text-secondary mt-2 mb-0">
                        Prestasi lama tetap memakai slug kategorinya, jadi kategori yang masih terisi tidak dapat dihapus.
                    </p>
                @endpermission
            </x-admin.card>
        </div>
    </div>
@endsection
