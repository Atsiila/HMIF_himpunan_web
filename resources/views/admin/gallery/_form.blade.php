@php
    /** @var \App\Models\GalleryAlbum|null $album */
    $album = $album ?? null;
@endphp

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <x-form.input name="title" label="Nama Album" required :value="$album?->title"
            placeholder="Contoh: Pelatihan Web Development Batch 2" />

        <x-form.input name="slug" label="Slug URL" :value="$album?->slug"
            placeholder="kosongkan untuk membuat otomatis" hint="Hanya huruf, angka, dan tanda hubung; unik." />

        <x-form.textarea name="description" label="Keterangan Album" :value="$album?->description" rows="4"
            hint="Maks. 2000 karakter, ditampilkan di halaman galeri publik." />

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <x-form.select name="category" label="Kategori Album" :options="$categories"
                    :selected="$album?->category ?? 'kegiatan'" required placeholder="false" />
            </div>
            <div class="col-12 col-md-6">
                <x-form.select name="event_id" label="Kaitkan dengan Kegiatan" :options="$events"
                    :selected="$album?->event_id" hint="Opsional, memudahkan publik menelusuri dokumentasi kegiatan." />
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <x-admin.card title="Status &amp; Sampul">
            <x-form.switch name="is_published" label="Tayang" text="Tampilkan album di website publik"
                :checked="$album?->is_published ?? true" />

            <x-form.file name="cover" label="Foto Sampul" accept=".jpg,.jpeg,.png,.webp,.gif,.svg"
                :preview="$album?->cover ? asset('storage/'.$album->cover) : null"
                hint="Kosongkan: sampul otomatis memakai foto pertama yang diunggah." />
        </x-admin.card>
    </div>
</div>
