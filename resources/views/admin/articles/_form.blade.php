@php
    /** @var \App\Models\Article|null $article */
    $article = $article ?? null;
@endphp

<div class="row g-4">
    <div class="col-12 col-lg-8">
        <x-form.input name="title" label="Judul" required :value="$article?->title"
            placeholder="Contoh: HMIF Membuka Pendaftaran Pengurus Baru" />

        <div class="row g-3">
            <div class="col-12 col-md-7">
                <x-form.input name="slug" label="Slug URL" :value="$article?->slug"
                    placeholder="kosongkan untuk membuat otomatis dari judul" hint="Hanya huruf, angka, dan tanda hubung. Dijamin unik." />
            </div>
            <div class="col-12 col-md-5">
                <x-form.select name="type" label="Jenis Konten" :options="$types" :selected="$article?->type ?? 'berita'" required
                    placeholder="false" />
            </div>
        </div>

        <x-form.textarea name="excerpt" label="Ringkasan (excerpt)" :value="$article?->excerpt" rows="3"
            hint="Maks. 500 karakter. Jika kosong, ringkasan dibuat otomatis dari isi tulisan." />

        <x-form.textarea name="content" label="Isi Konten" :rows="16" required :value="$article?->content"
            hint="Editor teks biasa. Tag yang diizinkan: p, br, strong, em, u, ul/ol/li, blockquote, h3-h5, a href. Lainnya dibersihkan saat disimpan." />
    </div>

    <div class="col-12 col-lg-4">
        <x-admin.card title="Publikasi">
            <x-form.select name="status" label="Status" :options="$statuses" :selected="$article?->status ?? 'draft'" required
                placeholder="false" />

            <x-form.input name="published_at" label="Tayang pada" type="datetime-local"
                :value="$article?->published_at?->format('Y-m-d\TH:i')"
                hint="Kosong + status Terbit berarti tayang sekarang." />

            <x-form.select name="article_category_id" label="Kategori" :options="$categories"
                :selected="$article?->article_category_id" />

            <x-form.select name="author_id" label="Penulis" :options="$authors"
                :selected="$article?->author_id ?? auth()->id()" placeholder="false" />

            <x-form.switch name="is_featured" label="Konten unggulan" text="Tampilkan sebagai artikel utama"
                :checked="$article?->is_featured" />

            <x-form.file name="cover" label="Sampul (gambar)" accept=".jpg,.jpeg,.png,.webp,.gif,.svg"
                :preview="$article?->cover ? asset('storage/'.$article->cover) : null"
                hint="Maks. 2 MB. Disimpan di disk public agar dipakai halaman publik." />
        </x-admin.card>
    </div>
</div>
