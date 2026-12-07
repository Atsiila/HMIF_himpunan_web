@extends('layouts.admin')

@section('title', 'Berita & Artikel')
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Berita &amp; Artikel" subtitle="Konten yang dibaca halaman publik: berita, artikel, dan pengumuman website.">
        @slot('actions')
            @permission('content.manage')
                <a href="{{ route('admin.articles.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Tulis Konten
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-admin.stat label="Total Konten" :value="$articles->total()" icon="bi-newspaper" tone="navy" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Masih Draf" :value="$draftCount" icon="bi-pencil-square" tone="warning" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Konten Unggulan" :value="$featuredCount" icon="bi-star-fill" tone="success" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Kategori" :value="count($categories)" icon="bi-tags-fill" tone="info" /></div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <x-admin.card title="Daftar Konten" bodyClass="p-0">
                <form method="GET" action="{{ route('admin.articles.index') }}" class="row g-2 p-3 pb-0 align-items-end">
                    <div class="col-12 col-md-4">
                        <x-form.input name="q" label="Cari judul" :value="request('q')" placeholder="Kata kunci judul atau ringkasan" col="" />
                    </div>
                    <div class="col-6 col-md-3">
                        <x-form.select name="category" label="Kategori" :options="$categories" :selected="request('category')" col="" />
                    </div>
                    <div class="col-6 col-md-2">
                        <x-form.select name="type" label="Jenis" :options="$types" :selected="request('type')" col="" />
                    </div>
                    <div class="col-6 col-md-2">
                        <x-form.select name="status" label="Status" :options="$statuses" :selected="request('status')" col="" />
                    </div>
                    <div class="col-6 col-md-1 d-grid mb-3">
                        <button class="btn btn-sm btn-primary" type="submit" title="Terapkan filter"><i class="bi bi-funnel"></i></button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-small text-secondary">
                                <th>Judul</th>
                                <th>Kategori</th>
                                <th>Jenis</th>
                                <th>Status</th>
                                <th>Penulis</th>
                                <th class="text-center">Dibaca</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($articles as $article)
                                <tr>
                                    <td>
                                        <div class="d-flex gap-2 align-items-center">
                                            @if ($article->cover)
                                                <img src="{{ asset('storage/'.$article->cover) }}" alt="" width="46" height="34" class="rounded object-fit-cover">
                                            @else
                                                <span class="avatar-circle" style="width:46px;height:34px;border-radius:.375rem;font-size:.7rem;">
                                                    <i class="bi bi-image"></i>
                                                </span>
                                            @endif
                                            <div>
                                                <div class="fw-semibold">{{ $article->title }}</div>
                                                <div class="small text-secondary">/{{ $article->slug }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if ($article->category)
                                            <span class="badge" style="background: {{ $article->category->color }}1f; color: {{ $article->category->color }};">
                                                {{ $article->category->name }}
                                            </span>
                                        @else
                                            <span class="text-secondary small">Tanpa kategori</span>
                                        @endif
                                    </td>
                                    <td class="small text-capitalize">{{ $article->type }}</td>
                                    <td>
                                        <x-status-badge :status="$article->status" />
                                        @if ($article->is_featured)
                                            <x-status-badge status="done" label="Unggulan" />
                                        @endif
                                    </td>
                                    <td class="small">{{ $article->author?->name ?? '—' }}</td>
                                    <td class="text-center small">{{ number_format($article->views, 0, ',', '.') }}</td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            @permission('content.manage')
                                                <a href="{{ route('admin.articles.edit', $article) }}" class="btn btn-outline-secondary" title="Ubah">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <button type="button" class="btn btn-outline-danger"
                                                    data-delete-url="{{ route('admin.articles.destroy', $article) }}"
                                                    data-delete-name="konten ini" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            @endpermission
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <x-admin.empty icon="bi-newspaper" title="Belum ada konten"
                                            text="Tulis berita atau artikel pertama untuk halaman publik." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-3 py-2">{{ $articles->links() }}</div>
            </x-admin.card>
        </div>

        <div class="col-12 col-xl-4">
            <x-admin.card title="Kategori Konten">
                <ul class="list-unstyled mb-3">
                    @forelse ($categories as $id => $name)
                        <li class="d-flex justify-content-between align-items-center py-1 border-bottom small">
                            <span>{{ $name }}</span>
                            <span class="text-secondary">{{ \App\Models\Article::where('article_category_id', $id)->count() }} konten</span>
                        </li>
                    @empty
                        <li class="small text-secondary">Belum ada kategori. Buat satu di bawah ini.</li>
                    @endforelse
                </ul>

                @permission('content.manage')
                    <form method="POST" action="{{ route('admin.articles.categories.store') }}" class="row g-2">
                        @csrf
                        <div class="col-12">
                            <x-form.input name="name" label="Nama Kategori Baru" required placeholder="Contoh: Kabar Organisasi" col="" />
                        </div>
                        <div class="col-8">
                            <x-form.input name="color" label="Warna Label" type="color" value="#2f81fd" required col="" />
                        </div>
                        <div class="col-4 d-flex align-items-end">
                            <button class="btn btn-sm btn-primary w-100" type="submit"><i class="bi bi-plus-lg"></i> Tambah</button>
                        </div>
                    </form>
                @endpermission
            </x-admin.card>
        </div>
    </div>
@endsection
