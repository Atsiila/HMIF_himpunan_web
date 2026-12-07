@php
    /** @var \App\Models\Program $program */
    $program = $program ?? new \App\Models\Program();
@endphp

<div class="row g-3">
    <div class="col-12 col-md-8">
        <x-form.input name="name" label="Nama Program Kerja" :value="$program->name" required placeholder="Contoh: Pelatihan Kepemimpinan Dasar" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.input name="code" label="Kode" :value="$program->code" placeholder="Otomatis jika kosong" hint="Mis. PRG-001" />
    </div>

    <div class="col-12 col-md-6">
        <x-form.select name="department_id" label="Departemen" :options="$departments->pluck('name', 'id')" :selected="$program->department_id" placeholder="— Tanpa departemen —" />
    </div>
    <div class="col-12 col-md-6">
        <x-form.select name="division_id" label="Divisi" :options="$divisions->mapWithKeys(fn ($d) => [$d->id => $d->name])" :selected="$program->division_id" placeholder="— Tanpa divisi —" />
    </div>

    <div class="col-12 col-md-6">
        <x-form.select name="pic_member_id" label="Penanggung Jawab (PIC)" :options="$members->pluck('full_name', 'id')" :selected="$program->pic_member_id" placeholder="— Pilih anggota —" />
    </div>
    <div class="col-12 col-md-6">
        <x-form.select name="status" label="Status" :options="$statuses" :selected="$program->status" :placeholder="false" required />
    </div>

    <div class="col-12">
        <x-form.textarea name="description" label="Deskripsi" :value="$program->description" rows="3" placeholder="Ringkasan program kerja" />
    </div>
    <div class="col-12">
        <x-form.textarea name="targets" label="Target / Sasaran" :value="$program->targets" rows="2" placeholder="Contoh: 30 peserta rampung dalam 1 semester" />
    </div>

    <div class="col-12 col-md-4">
        <x-form.input name="budget" label="Anggaran (Rp)" type="number" step="1" min="0" :value="$program->budget" inputmode="numeric" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.input name="start_date" label="Tanggal Mulai" type="date" :value="$program->start_date?->format('Y-m-d')" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.input name="end_date" label="Tanggal Selesai" type="date" :value="$program->end_date?->format('Y-m-d')" />
    </div>

    <div class="col-12 col-md-6">
        <x-form.file name="image" label="Gambar Sampul" accept="image/*" hint="jpg/png/webp, maks 2MB. Untuk konten publik." :preview="$program->image ? asset('storage/' . $program->image) : null" />
    </div>
    <div class="col-12 col-md-6 d-flex align-items-end">
        <x-form.switch name="is_published" label="Tampilkan" text="Publikasikan program ke website" :checked="$program->exists ? $program->is_published : true" />
    </div>

    <div class="col-12">
        <div class="alert alert-light border small mb-0">
            <i class="bi bi-info-circle me-1"></i>
            Program akan terikat pada periode aktif: <strong>{{ $period?->name ?? '— belum ada periode aktif —' }}</strong>.
        </div>
    </div>
</div>
