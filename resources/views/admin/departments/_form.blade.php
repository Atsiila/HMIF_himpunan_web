@php
    $isEdit = $department->exists;
    $action = $isEdit ? route('admin.departments.update', $department) : route('admin.departments.store');
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" data-validate novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-admin.card title="Identitas Divisi">
                <div class="row g-3">
                    <x-form.input name="name" label="Nama divisi" col="col-12 col-md-8" required
                                  :value="$department->name" placeholder="Contoh: Hubungan Masyarakat"/>

                    <x-form.input name="code" label="Kode" col="col-6 col-md-4" required
                                  :value="$department->code" placeholder="Contoh: HUMAS"
                                  hint="Unik dalam satu periode."/>

                    <x-form.input name="slug" label="Slug (opsional)" col="col-12 col-md-6"
                                  :value="$department->slug" placeholder="Kosongkan untuk membuat otomatis"
                                  hint="Slug dibuat dari nama + kode periode dan dijamin unik."/>

                    <x-form.input name="sort_order" label="Urutan tampil" col="col-6 col-md-3" type="number"
                                  :value="$department->sort_order ?? 0" inputmode="numeric"/>

                    <div class="col-6 col-md-3">
                        <x-form.switch name="is_published" label="Tampilkan di website" text="Publik"
                                       :checked="(bool) ($department->is_published ?? true)"/>
                    </div>

                    <x-form.textarea name="description" label="Deskripsi tugas pokok" col="col-12" rows="4"
                                     :value="$department->description"
                                     hint="Ringkasan peran divisi; ditampilkan pada halaman organisasi website."/>
                </div>
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-4">
            <x-admin.card title="Logo & Penanggung Jawab">
                <img src="{{ $department->logo ? asset('storage/' . $department->logo) : asset('images/logo-placeholder.svg') }}"
                     alt="Logo divisi" class="rounded border bg-white p-2 mb-3" width="96" height="96"
                     style="object-fit: contain;">

                <x-form.file name="logo" label="Logo divisi" accept=".jpg,.jpeg,.png,.webp,.svg"
                             :preview="$department->logo ? asset('storage/' . $department->logo) : null"
                             hint="PNG/SVG/WebP maksimal 2 MB."/>

                <x-form.select name="head_member_id" label="Kepala divisi" :options="$memberOptions"
                               :selected="$department->head_member_id"
                               placeholder="— Belum ditunjuk —"
                               hint="Biasanya terisi otomatis dari penugasan jabatan Kepala Divisi."/>

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save"></i> {{ $isEdit ? 'Simpan perubahan' : 'Simpan divisi' }}
                    </button>
                    <a href="{{ $isEdit ? route('admin.departments.show', $department) : route('admin.departments.index') }}"
                       class="btn btn-light btn-sm">Batal</a>
                </div>
            </x-admin.card>
        </div>
    </div>
</form>
