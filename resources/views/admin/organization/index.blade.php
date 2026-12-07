@extends('layouts.admin')

@section('title', 'Profil Organisasi')
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Profil Organisasi"
        subtitle="Visi, misi, tujuan, nilai, dan sejarah yang dibaca halaman profil website publik." />

    <div class="alert alert-light border small">
        <i class="bi bi-info-circle me-1"></i>
        Urutan tampil ditentukan kolom <code>sort_order</code>; konten hanya tampil di publik bila
        <strong>Tayang</strong> aktif. Berkas lama tidak dihapus saat diganti — gunakan tombol hapus untuk membersihkannya.
    </div>

    <div class="row g-4 mb-4">
        @foreach ($types as $type => $meta)
            <div class="col-12 col-lg-6">
                <x-admin.card :title="$meta['label']" :actions="($statements[$type] ?? collect())->count().' butir'">
                    @forelse ($statements[$type] ?? collect() as $statement)
                        <div class="border rounded p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-semibold">
                                        <i class="bi {{ $statement->icon ?: $meta['icon'] }} text-primary me-1"></i>
                                        {{ $statement->title ?: $meta['label'] }}
                                    </div>
                                    <div class="small text-secondary mt-1">
                                        Urut {{ $statement->sort_order }} ·
                                        <x-status-badge :status="$statement->is_published ? 'published' : 'draft'" />
                                    </div>
                                </div>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#statement-{{ $statement->getKey() }}" aria-expanded="false">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger"
                                        data-delete-url="{{ route('admin.organization.statements.destroy', $statement) }}"
                                        data-delete-name="konten {{ Str::lower($meta['label']) }} ini">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>

                            <p class="small mb-0 mt-2">{{ $statement->content }}</p>

                            <div class="collapse mt-3 {{ $errors->any() && old('id') == $statement->getKey() ? 'show' : '' }}"
                                id="statement-{{ $statement->getKey() }}">
                                @include('admin.organization._statement-form', ['statement' => $statement, 'formType' => $type])
                            </div>
                        </div>
                    @empty
                        <x-admin.empty :icon="$meta['icon']" :title="'Belum ada '.Str::lower($meta['label'])"
                            text="Tambahkan agar halaman profil publik tidak kosong." />
                    @endforelse

                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse"
                        data-bs-target="#add-statement-{{ $type }}">
                        <i class="bi bi-plus-lg me-1"></i>Tambah {{ $meta['label'] }}
                    </button>

                    <div class="collapse mt-3" id="add-statement-{{ $type }}">
                        @include('admin.organization._statement-form', ['statement' => null, 'formType' => $type])
                    </div>
                </x-admin.card>
            </div>
        @endforeach
    </div>

    <x-admin.card title="Sejarah / Kronologi Organisasi" :actions="$milestones->count().' peristiwa'"
        bodyClass="p-0">
        <div class="p-3 border-bottom">
            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#add-milestone">
                <i class="bi bi-plus-lg me-1"></i>Tambah Peristiwa
            </button>
            <div class="collapse mt-3" id="add-milestone">
                @include('admin.organization._milestone-form', ['milestone' => null])
            </div>
        </div>

        @if ($milestones->isEmpty())
            <x-admin.empty icon="bi-clock-history" title="Belum ada kronologi"
                text="Catat peristiwa penting organisasi, misalnya tahun berdiri (isi contoh, bukan data resmi)." />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-small text-secondary">
                            <th style="width:80px">Tahun</th>
                            <th style="width:90px">Foto</th>
                            <th>Peristiwa</th>
                            <th style="width:70px">Urut</th>
                            <th style="width:100px">Status</th>
                            <th class="text-end" style="width:100px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($milestones as $milestone)
                            <tr>
                                <td class="fw-bold">{{ $milestone->year }}</td>
                                <td>
                                    @if ($milestone->image)
                                        <img src="{{ asset('storage/'.$milestone->image) }}" alt="" width="72" height="48" class="rounded object-fit-cover">
                                    @else
                                        <span class="text-secondary small">—</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $milestone->title }}</div>
                                    <div class="small text-secondary">{{ Str::limit($milestone->description, 120) }}</div>
                                </td>
                                <td class="small">{{ $milestone->sort_order }}</td>
                                <td><x-status-badge :status="$milestone->is_published ? 'published' : 'draft'" /></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#milestone-{{ $milestone->getKey() }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger"
                                            data-delete-url="{{ route('admin.organization.milestones.destroy', $milestone) }}"
                                            data-delete-name="kronologi {{ $milestone->year }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr class="collapse-row">
                                <td colspan="6" class="p-0">
                                    <div class="collapse {{ old('id') == $milestone->getKey() && $errors->any() ? 'show' : '' }}"
                                        id="milestone-{{ $milestone->getKey() }}">
                                        <div class="p-3 bg-light">
                                            @include('admin.organization._milestone-form', ['milestone' => $milestone])
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>
@endsection
