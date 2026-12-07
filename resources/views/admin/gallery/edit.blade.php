@extends('layouts.admin')

@section('title', 'Kelola Album: '.$album->title)
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Kelola Album" :subtitle="$album->title" :back="route('admin.gallery.index')" />

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <x-admin.card title="Detail Album" bodyClass="p-0">
                <form method="POST" action="{{ route('admin.gallery.update', $album) }}" enctype="multipart/form-data" class="p-3">
                    @csrf
                    @method('PUT')
                    @include('admin.gallery._form')

                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Album</button>
                        <button type="button" class="btn btn-outline-danger btn-sm ms-auto"
                            data-delete-url="{{ route('admin.gallery.destroy', $album) }}"
                            data-delete-name="album {{ $album->title }}">
                            <i class="bi bi-trash me-1"></i>Hapus Album
                        </button>
                    </div>
                </form>
            </x-admin.card>
        </div>

        <div class="col-12 col-xl-5">
            @permission('content.manage')
                <x-admin.card title="Unggah Banyak Foto" actions="maks. 20 file / unggah">
                    <form method="POST" action="{{ route('admin.gallery.photos.store', $album) }}" enctype="multipart/form-data"
                        id="photo-form">
                        @csrf

                        <div id="photo-rows" class="d-flex flex-column gap-3">
                            <div class="input-group align-items-start" data-photo-row>
                                <div class="flex-grow-1">
                                    <input type="file" class="form-control form-control-sm" name="images[]"
                                        accept=".jpg,.jpeg,.png,.webp,.gif" required data-photo-file>
                                    <input type="text" class="form-control form-control-sm mt-2" name="captions[]"
                                        maxlength="255" placeholder="Keterangan foto (opsional)">
                                </div>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-remove-photo title="Kosongkan baris">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-3">
                            <button type="button" class="btn btn-sm btn-outline-primary" id="add-photo-row">
                                <i class="bi bi-plus-lg me-1"></i>Tambah Baris
                            </button>
                            <button type="submit" class="btn btn-sm btn-primary ms-auto">
                                <i class="bi bi-upload me-1"></i>Unggah Foto
                            </button>
                        </div>
                        <p class="small text-secondary mt-2 mb-0">
                            Setiap file maksimal 2 MB. Foto diurutkan sesuai urutan unggah dan bisa dihapus satu per satu di bawah ini.
                        </p>
                    </form>
                </x-admin.card>
            @endpermission

            <x-admin.card title="Isi Album" :actions="$album->photos->count().' foto'" bodyClass="p-0">
                @if ($album->photos->isEmpty())
                    <x-admin.empty icon="bi-camera" title="Album masih kosong"
                        text="Unggah foto pertama untuk album ini." />
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr class="text-small text-secondary">
                                    <th style="width:88px">Foto</th>
                                    <th>Keterangan</th>
                                    <th style="width:70px">Urut</th>
                                    <th class="text-end" style="width:70px">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($album->photos as $photo)
                                    <tr>
                                        <td>
                                            <img src="{{ asset('storage/'.$photo->image_path) }}" alt="{{ $photo->caption }}"
                                                width="72" height="54" class="rounded object-fit-cover">
                                            @if ($album->cover === $photo->image_path)
                                                <div class="small text-success"><i class="bi bi-star-fill me-1"></i>Sampul</div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="small">{{ $photo->caption ?? '—' }}</span>
                                            <div class="small text-secondary">{{ basename($photo->image_path) }}</div>
                                        </td>
                                        <td class="small">{{ $photo->sort_order }}</td>
                                        <td class="text-end">
                                            @permission('content.manage')
                                                <button type="button" class="btn btn-sm btn-outline-danger"
                                                    data-delete-url="{{ route('admin.gallery.photos.destroy', $photo) }}"
                                                    data-delete-name="foto ini">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            @endpermission
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-admin.card>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const rows = document.getElementById('photo-rows');
        if (!rows) return;

        const template = () => {
            const wrapper = document.createElement('div');
            wrapper.className = 'input-group align-items-start';
            wrapper.setAttribute('data-photo-row', '');
            wrapper.innerHTML =
                '<div class="flex-grow-1">' +
                '<input type="file" class="form-control form-control-sm" name="images[]" accept=".jpg,.jpeg,.png,.webp,.gif" required data-photo-file>' +
                '<input type="text" class="form-control form-control-sm mt-2" name="captions[]" maxlength="255" placeholder="Keterangan foto (opsional)">' +
                '</div>' +
                '<button type="button" class="btn btn-outline-secondary btn-sm" data-remove-photo title="Kosongkan baris"><i class="bi bi-x-lg"></i></button>';
            return wrapper;
        };

        document.getElementById('add-photo-row')?.addEventListener('click', () => {
            if (rows.querySelectorAll('[data-photo-row]').length >= 20) return;
            rows.appendChild(template());
        });

        rows.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-photo]');
            if (!button) return;

            const row = button.closest('[data-photo-row]');
            if (rows.querySelectorAll('[data-photo-row]').length > 1) {
                row.remove();
            } else {
                row.querySelector('[data-photo-file]').value = '';
                row.querySelector('input[type=text]').value = '';
            }
        });
    })();
</script>
@endpush
