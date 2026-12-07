@php
    /** @var \App\Models\OrganizationMilestone|null $milestone */
    $milestone = $milestone ?? null;
    $editing = (bool) ($milestone?->exists ?? false);
@endphp

<form method="POST" action="{{ route('admin.organization.milestones.store') }}" enctype="multipart/form-data"
    class="row g-3" novalidate>
    @csrf
    @if ($editing)
        <input type="hidden" name="id" value="{{ $milestone->getKey() }}">
    @endif

    <div class="col-6 col-md-2">
        <x-form.input name="year" label="Tahun" type="number" min="1945" :max="date('Y') + 5" required
            :value="$milestone?->year" placeholder="{{ date('Y') }}" />
    </div>

    <div class="col-12 col-md-5">
        <x-form.input name="title" label="Peristiwa" required :value="$milestone?->title"
            placeholder="Contoh: HMIF resmi didirikan (data contoh)" />
    </div>

    <div class="col-6 col-md-2">
        <x-form.input name="sort_order" label="Urut" type="number" min="0" max="9999"
            :value="$milestone?->sort_order ?? 0" />
    </div>

    <div class="col-6 col-md-3 d-flex align-items-end pb-3">
        <x-form.switch name="is_published" label="Tayang" text="Tampilkan di lini masa publik"
            :checked="$milestone?->is_published ?? true" col="mb-0" />
    </div>

    <div class="col-12">
        <x-form.textarea name="description" label="Keterangan" :value="$milestone?->description" rows="3" required />
    </div>

    <div class="col-12 col-md-8">
        <x-form.file name="image" label="Foto Pendukung (opsional)" accept=".jpg,.jpeg,.png,.webp,.gif,.svg"
            :preview="$milestone?->image ? asset('storage/'.$milestone->image) : null" hint="Maks. 2 MB." />
    </div>

    <div class="col-12 col-md-4 d-flex align-items-end gap-2 pb-3">
        <button type="submit" class="btn btn-sm btn-primary">
            <i class="bi bi-save me-1"></i>{{ $editing ? 'Simpan' : 'Tambah Kronologi' }}
        </button>
        @if ($editing)
            <a href="{{ route('admin.organization.index') }}" class="btn btn-sm btn-outline-secondary">Tutup</a>
        @endif
    </div>
</form>
