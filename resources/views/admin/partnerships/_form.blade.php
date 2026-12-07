@php
    /** @var \App\Models\Partnership|null $partnership */
    $partnership = $partnership ?? null;
@endphp

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <x-form.input name="name" label="Nama Mitra / Instansi" required :value="$partnership?->name"
            placeholder="Contoh: PT Teknologi Nusantara, Dicoding Indonesia, GDSC, dll." />

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <x-form.select name="category" label="Kategori Kerja Sama" :options="$categories"
                    :selected="$partnership?->category ?? 'industri'" required :placeholder="false" />
            </div>
            <div class="col-12 col-md-6">
                <x-form.input name="sort_order" label="Urutan Tampil" type="number" min="0"
                    :value="$partnership?->sort_order ?? 0" hint="Angka lebih kecil tampil lebih awal." />
            </div>
        </div>

        <x-form.input name="website_url" label="Website / Tautan Mitra" type="url" :value="$partnership?->website_url"
            placeholder="https://contoh-mitra.id" hint="Opsional — pengunjung bisa mengklik kartu mitra untuk membuka tautan ini." />

        <x-form.textarea name="description" label="Keterangan Singkat Kerja Sama" :value="$partnership?->description" rows="4"
            placeholder="Contoh: Mitra pelatihan web development, Media Partner Seminar Nasional, atau Sponsor Utama."
            hint="Opsional — tampil ringkas di kartu kerja sama yang bergerak di halaman depan." />
    </div>

    <div class="col-12 col-lg-4">
        <x-admin.card title="Logo &amp; Tayang">
            <x-form.file name="logo" label="Logo Mitra" accept=".jpg,.jpeg,.png,.webp,.gif,.svg"
                :preview="$partnership?->logo_url"
                hint="Disarankan PNG/SVG transparan, maks. 2 MB. Jika kosong, inisial nama otomatis digunakan." />

            <x-form.switch name="is_published" label="Tayang" text="Tampilkan di beranda website publik"
                :checked="$partnership?->is_published ?? true" />
        </x-admin.card>
    </div>
</div>
