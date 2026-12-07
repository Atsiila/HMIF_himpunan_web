{{-- Formulir bersama barang inventaris (create & edit). --}}
<div class="row g-3">
    <div class="col-12 col-md-4">
        <x-form.input name="code" label="Kode Barang" :value="$item->code ?? ''" required placeholder="mis. BRNG-007"
            hint="Kode unik untuk seluruh inventaris organisasi." />
    </div>
    <div class="col-12 col-md-8">
        <x-form.input name="name" label="Nama Barang" :value="$item->name ?? ''" required placeholder="mis. Tenda Roda (data contoh)" />
    </div>

    <div class="col-12 col-md-4">
        <x-form.select name="category" label="Kategori" :options="$kategoriOptions" :selected="$item->category ?? 'umum'" required placeholder="false" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.input name="quantity" label="Jumlah Tersedia" type="number" min="0" inputmode="numeric" :value="$item->quantity ?? 0" required
            hint="Stok yang siap dipinjam. Jumlah otomatis berkurang saat dicatat peminjaman." />
    </div>
    <div class="col-12 col-md-4">
        <x-form.input name="unit" label="Satuan" :value="$item->unit ?? 'pcs'" required placeholder="pcs / unit / set" />
    </div>

    <div class="col-12 col-md-4">
        <x-form.select name="condition" label="Kondisi" :options="$kondisiOptions" :selected="$item->condition ?? 'baik'" required placeholder="false" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.input name="location" label="Lokasi Penyimpanan" :value="$item->location ?? ''" placeholder="mis. Gudang Sekretariat" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.input name="acquired_at" label="Tanggal Perolehan" type="date"
            :value="isset($item) && $item->acquired_at ? $item->acquired_at->format('Y-m-d') : ''" />
    </div>

    <div class="col-12 col-md-6">
        <x-form.select name="department_id" label="Penanggung Jawab Departemen" :options="$departmentOptions" :selected="$item->department_id ?? ''" placeholder="Belum ditentukan" />
    </div>
    <div class="col-12 col-md-6">
        <x-form.file name="image" label="Foto Barang" accept=".jpg,.jpeg,.png,.webp,.gif,.svg" hint="Maksimal 2 MB. Dipakai untuk dokumentasi inventaris." />
        @if (! empty($item?->image))
            <div class="small text-muted mt-1">
                Foto saat ini:
                <img src="{{ asset('storage/' . $item->image) }}?t={{ $item->updated_at?->timestamp }}" alt="" width="48" height="48" class="rounded object-fit-cover border">
            </div>
        @endif
    </div>
</div>
