@php
    /** @var \App\Models\Achievement|null $achievement */
    $achievement = $achievement ?? null;
@endphp

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <x-form.input name="title" label="Nama Prestasi" required :value="$achievement?->title"
            placeholder="Contoh: Juara 1 Competitive Programming tingkat Nasional" />

        <x-form.textarea name="description" label="Deskripsi" :value="$achievement?->description" rows="5"
            hint="Ceritakan singkat prestasi ini; ditampilkan sebagai keterangan pada kartu prestasi." />

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <x-form.input name="organizer" label="Penyelenggara" :value="$achievement?->organizer"
                    placeholder="Contoh: Panitia Contoh Tingkat Nasional" />
            </div>
            <div class="col-12 col-md-6">
                <x-form.input name="achieved_at" label="Tanggal Pencapaian" type="date" required
                    :value="$achievement?->achieved_at?->format('Y-m-d')" />
            </div>
            <div class="col-12 col-md-6">
                <x-form.select name="level" label="Tingkat" :options="$levels"
                    :selected="$achievement?->level ?? 'nasional'" required :placeholder="false" />
            </div>
            <div class="col-12 col-md-6">
                <x-form.select name="category" label="Kategori" :options="$categories"
                    :selected="$achievement?->category" required :placeholder="false" />
            </div>
            <div class="col-12 col-md-6">
                <x-form.select name="member_id" label="Anggota Peraih" :options="$members"
                    :selected="$achievement?->member_id" hint="Opsional — pilih dari daftar anggota aktif." />
            </div>
            <div class="col-12 col-md-6">
                <x-form.select name="department_id" label="Departemen" :options="$departments"
                    :selected="$achievement?->department_id" hint="Opsional — atas nama departemen mana prestasi diraih." />
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <x-admin.card title="Dokumentasi &amp; Tayang">
            <x-form.file name="image" label="Foto Sertifikat / Dokumentasi" accept=".jpg,.jpeg,.png,.webp,.gif,.svg"
                :preview="$achievement?->image ? asset('storage/'.$achievement->image) : null"
                hint="Maks. 2 MB, disimpan di disk public." />

            <x-form.switch name="is_published" label="Tayang" text="Tampilkan di halaman prestasi website"
                :checked="$achievement?->is_published ?? true" />
        </x-admin.card>
    </div>
</div>
