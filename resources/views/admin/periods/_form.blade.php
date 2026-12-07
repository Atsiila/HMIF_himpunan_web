@php
    $isEdit = $period->exists;
    $action = $isEdit ? route('admin.periods.update', $period) : route('admin.periods.store');
@endphp

<form method="POST" action="{{ $action }}" data-validate novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-admin.card title="Identitas Periode">
                <div class="row g-3">
                    <x-form.input name="name" label="Nama periode" col="col-12" required
                                  :value="$period->name" placeholder="Contoh: Kepengurusan 2026/2027"/>

                    <x-form.input name="code" label="Kode periode" col="col-12 col-md-6" required
                                  :value="$period->code" placeholder="Contoh: PER-2026A"
                                  hint="Kode unik, dipakai pada nomor surat dan penanda data."/>

                    <x-form.select name="status" label="Status" col="col-12 col-md-6" required
                                   :options="['draft' => 'Draft (belum dipakai)', 'active' => 'Aktif (periode berjalan)', 'archived' => 'Arsip (riwayat)']"
                                   :selected="$period->status ?? 'draft'"
                                   hint="Memilih Aktif akan mengarsipkan periode aktif sebelumnya tanpa menghapus datanya."/>

                    <x-form.input name="year_start" label="Tahun mulai" col="col-6 col-md-4" type="number" required
                                  :value="$period->year_start ?? date('Y')" inputmode="numeric"/>

                    <x-form.input name="year_end" label="Tahun akhir" col="col-6 col-md-4" type="number" required
                                  :value="$period->year_end ?? (date('Y') + 1)" inputmode="numeric"/>

                    <x-form.input name="start_date" label="Tanggal mulai" col="col-12 col-md-4" type="date"
                                  :value="$period->start_date?->format('Y-m-d')"/>

                    <x-form.input name="end_date" label="Tanggal selesai" col="col-12 col-md-6" type="date"
                                  :value="$period->end_date?->format('Y-m-d')"/>

                    <div class="col-12 col-md-6">
                        <x-form.switch name="show_in_archive" label="Tampilkan pada halaman arsip website"
                                       text="Periode ini boleh ditampilkan di arsip kepengurusan website"
                                       :checked="(bool) ($period->show_in_archive ?? true)"/>
                    </div>

                    <x-form.textarea name="description" label="Deskripsi" col="col-12" rows="3"
                                     :value="$period->description" hint="Ringkasan fokus kerja periode; dipakai di halaman organisasi website."/>
                </div>
            </x-admin.card>
        </div>

        <div class="col-12 col-lg-4">
            <x-admin.card title="Catatan Persistensi">
                <ul class="small text-secondary ps-3 mb-3">
                    <li>Mengganti status tidak menghapus departemen, divisi, jabatan, penugasan, program, maupun transaksi periode lama.</li>
                    <li>Semua data baru mengikuti periode aktif saat dibuat.</li>
                    <li>Hanya periode berstatus draft yang boleh dihapus.</li>
                </ul>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save"></i> {{ $isEdit ? 'Simpan perubahan' : 'Simpan periode' }}
                    </button>
                    <a href="{{ $isEdit ? route('admin.periods.show', $period) : route('admin.periods.index') }}"
                       class="btn btn-light btn-sm">Batal</a>
                </div>
            </x-admin.card>
        </div>
    </div>
</form>
