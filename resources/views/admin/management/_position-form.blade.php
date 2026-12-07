@php
    $isEdit = $position->exists;
    $action = $isEdit
        ? route('admin.management.positions.update', $position)
        : route('admin.management.positions.store');
@endphp

<form method="POST" action="{{ $action }}" data-validate novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-admin.card title="Rincian Jabatan">
                <div class="row g-3">
                    <x-form.input name="name" label="Nama jabatan" col="col-12 col-md-8" required
                                  :value="$position->name" placeholder="Contoh: Kepala Divisi MSDMO"/>

                    <x-form.input name="code" label="Kode jabatan" col="col-12 col-md-4" required
                                  :value="$position->code" placeholder="Contoh: KD-MSDMO"
                                  hint="Unik dalam satu periode."/>

                    <div class="col-12 col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="tier" class="form-label mb-0">Tingkat jabatan <span class="text-danger">*</span></label>
                            @permission('management.manage')
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" data-bs-toggle="modal" data-bs-target="#tiersModal">
                                    <i class="bi bi-sliders"></i> Tambah / Edit Tingkat
                                </button>
                            @endpermission
                        </div>
                        <select name="tier" id="tier" class="form-select @error('tier') is-invalid @enderror" required>
                            <option value="">— Pilih —</option>
                            @foreach ($tiers as $value => $label)
                                <option value="{{ $value }}" @selected(old('tier', $position->tier) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('tier')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Tingkat Kepala Divisi otomatis menandai pemegangnya sebagai kepala divisi.</div>
                    </div>

                    <x-form.input name="sort_order" label="Urutan tampil" col="col-6 col-md-3" type="number"
                                  :value="$position->sort_order ?? 0" inputmode="numeric"/>

                    <div class="col-6 col-md-3">
                        <x-form.switch name="is_published" label="Tampilkan di struktur organisasi website"
                                       text="Publik" :checked="(bool) ($position->is_published ?? true)"/>
                    </div>

                    <x-form.select name="department_id" label="Divisi" :options="$departmentOptions"
                                   :selected="$position->department_id" col="col-12 col-md-6"
                                   placeholder="— Jabatan inti (tanpa divisi) —"/>

                    <x-form.select name="division_id" label="Sub-Divisi (opsional)" :options="$divisionOptions"
                                   :selected="$position->division_id" col="col-12 col-md-6"
                                   placeholder="— Bukan jabatan sub-divisi —"
                                   hint="Opsional — hanya diisi jika divisi memiliki sub-divisi."/>

                    <x-form.select name="parent_id" label="Jabatan induk" :options="$parentOptions"
                                   :selected="$position->parent_id" col="col-12 col-md-6"
                                   placeholder="— Tidak ada —"/>
                </div>
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-4">
            <x-admin.card title="Periode & Penugasan">
                <p class="small text-secondary">
                    Jabatan dibuat pada periode aktif
                    <strong>{{ $period?->name ?? 'belum ada periode aktif' }}</strong>.
                    Setelah disimpan, tugaskan pengurus melalui papan kepengurusan.
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save"></i> {{ $isEdit ? 'Simpan perubahan' : 'Simpan jabatan' }}
                    </button>
                    <a href="{{ route('admin.management.index') }}" class="btn btn-light btn-sm">Batal</a>
                </div>
            </x-admin.card>
        </div>
    </div>
</form>
