@php
    /** @var \App\Models\OrganizationStatement|null $statement */
    $statement = $statement ?? null;
    $formType = $formType ?? $statement?->type ?? 'visi';
    $typeOptions = collect($types)->map(fn (array $meta) => $meta['label'])->all();
    $editing = (bool) ($statement?->exists ?? false);
@endphp

<form method="POST" action="{{ route('admin.organization.statements.store') }}" class="row g-3" novalidate>
    @csrf
    @if ($editing)
        <input type="hidden" name="id" value="{{ $statement->getKey() }}">
    @endif

    <div class="col-12 col-md-3">
        <x-form.select name="type" label="Jenis Konten" :options="$typeOptions" :selected="$formType" required
            placeholder="false" hint="Menentukan bagian halaman profil yang menampilkan teks ini." />
    </div>

    <div class="col-12 col-md-4">
        <x-form.input name="title" label="Judul / Penanda" :value="$statement?->title"
            placeholder="Opsional, misalnya: Visi Ketua Umum" />
    </div>

    <div class="col-6 col-md-2">
        <x-form.input name="icon" label="Ikon" :value="$statement?->icon" placeholder="bi-eye" hint="Kelas Bootstrap Icon." />
    </div>

    <div class="col-3 col-md-1">
        <x-form.input name="sort_order" label="Urut" type="number" min="0" max="9999"
            :value="$statement?->sort_order ?? 0" />
    </div>

    <div class="col-3 col-md-2 d-flex align-items-end pb-3">
        <x-form.switch name="is_published" label="Tayang" text="Tayang di publik"
            :checked="$statement?->is_published ?? true" col="mb-0" />
    </div>

    <div class="col-12">
        <x-form.textarea name="content" label="Isi Teks" :value="$statement?->content" rows="4" required
            hint="Tuliskan satu butir per paragrais. Tag di luar daftar yang diizinkan akan dibersihkan saat disimpan." />
    </div>

    <div class="col-12 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary">
            <i class="bi bi-save me-1"></i>{{ $editing ? 'Simpan Perubahan' : 'Tambah Konten' }}
        </button>
        @if ($editing)
            <a href="{{ route('admin.organization.index') }}" class="btn btn-sm btn-outline-secondary">Tutup</a>
        @endif
    </div>
</form>
