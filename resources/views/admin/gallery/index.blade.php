@extends('layouts.admin')

@section('title', 'Galeri Foto')
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Galeri Foto" subtitle="Album dokumentasi kegiatan yang tampil di halaman publik Galeri.">
        @slot('actions')
            @permission('content.manage')
                <a href="{{ route('admin.gallery.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Album Baru
                </a>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-4"><x-admin.stat label="Total Album" :value="$albums->total()" icon="bi-folder2-open" tone="navy" /></div>
        <div class="col-6 col-lg-4"><x-admin.stat label="Total Foto" :value="$photoTotal" icon="bi-images" tone="info" /></div>
        <div class="col-6 col-lg-4"><x-admin.stat label="Album Terbit" :value="$publishedTotal" icon="bi-check2-circle" tone="success" /></div>
    </div>

    <x-admin.card title="Album" bodyClass="p-0">
        <form method="GET" action="{{ route('admin.gallery.index') }}" class="row g-2 p-3 pb-0 align-items-end">
            <div class="col-12 col-md-5">
                <x-form.input name="q" label="Cari album" :value="request('q')" placeholder="Nama album atau keterangan" col="" />
            </div>
            <div class="col-6 col-md-3">
                <x-form.select name="category" label="Kategori" :options="$categories" :selected="request('category')" col="" />
            </div>
            <div class="col-4 col-md-2">
                <x-form.select name="status" label="Status" :options="['published' => 'Terbit', 'draft' => 'Draf']"
                    :selected="request('status')" col="" />
            </div>
            <div class="col-2 col-md-1 d-grid mb-3">
                <button class="btn btn-sm btn-primary" type="submit" title="Terapkan filter"><i class="bi bi-funnel"></i></button>
            </div>
        </form>

        @if ($albums->isEmpty())
            <x-admin.empty icon="bi-images" title="Belum ada album" text="Buat album lalu unggah banyak foto sekaligus." />
        @else
            <div class="row g-3 p-3">
                @foreach ($albums as $album)
                    <div class="col-6 col-md-4 col-xl-3">
                        <div class="card h-100 border-0 shadow-sm overflow-hidden">
                            <div style="aspect-ratio: 4/3; background:#eef2f8;">
                                @if ($album->cover)
                                    <img src="{{ asset('storage/'.$album->cover) }}" alt="{{ $album->title }}"
                                        class="w-100 h-100 object-fit-cover">
                                @else
                                    <div class="h-100 d-flex align-items-center justify-content-center text-secondary"><i class="bi bi-image fs-3"></i></div>
                                @endif
                            </div>
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <h2 class="h6 mb-1">{{ $album->title }}</h2>
                                    <x-status-badge :status="$album->is_published ? 'published' : 'draft'" />
                                </div>
                                <p class="small text-secondary mb-2">{{ Str::limit($album->description, 60) }}</p>
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    <span class="badge badge-soft-info">{{ $categories[$album->category] ?? $album->category }}</span>
                                    <span class="badge badge-soft-primary"><i class="bi bi-camera me-1"></i>{{ $album->photos_count }} foto</span>
                                    @if ($album->event)
                                        <span class="badge badge-soft-success" title="{{ $album->event->title }}">
                                            <i class="bi bi-calendar-event me-1"></i>{{ Str::limit($album->event->title, 18) }}
                                        </span>
                                    @endif
                                </div>
                                @permission('content.manage')
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('admin.gallery.edit', $album) }}" class="btn btn-sm btn-outline-primary flex-grow-1">
                                            <i class="bi bi-pencil me-1"></i>Kelola Foto
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                            data-delete-url="{{ route('admin.gallery.destroy', $album) }}"
                                            data-delete-name="album {{ $album->title }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                @endpermission
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="px-3 py-2">{{ $albums->links() }}</div>
    </x-admin.card>
@endsection
