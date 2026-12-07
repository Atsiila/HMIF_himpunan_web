{{-- Formulir bersama surat masuk (create & edit). --}}
<div class="row g-3">
    <div class="col-12 col-md-6">
        <x-form.input name="letter_number" label="Nomor Surat (dari pengirim)" :value="$letter->letter_number ?? ''" required
            placeholder="mis. 123/UND-BEM/XI/2026" hint="Nomor yang tertera pada surat dari pengirim, bukan nomor internal HMIF." />
    </div>
    <div class="col-12 col-md-6">
        <x-form.input name="reference_number" label="Nomor Referensi (opsional)" :value="$letter->reference_number ?? ''"
            placeholder="Nomo agregat internal, mis. 045/ADM/HMIF/2026" hint="Kolom ini unik: kosongkan bila tidak dipakai." />
    </div>

    <div class="col-12 col-md-6">
        <x-form.input name="sender" label="Asal Surat / Pengirim" :value="$letter->sender ?? ''" required placeholder="mis. Badan Eksekutif Mahasiswa (data contoh)" />
    </div>
    <div class="col-12 col-md-6">
        <x-form.select name="letter_category_id" label="Kategori Surat" :options="$categories" :selected="$letter->letter_category_id ?? ''" placeholder="Tanpa kategori" />
    </div>

    <div class="col-12 col-md-4">
        <x-form.input name="letter_date" label="Tanggal Surat" type="date" :value="isset($letter) && $letter->letter_date ? $letter->letter_date->format('Y-m-d') : now()->toDateString()" required />
    </div>
    <div class="col-12 col-md-4">
        <x-form.input name="received_date" label="Tanggal Diterima" type="date" :value="isset($letter) && $letter->received_date ? $letter->received_date->format('Y-m-d') : now()->toDateString()" required />
    </div>
    <div class="col-12 col-md-4">
        <x-form.select name="status" label="Status" :options="['new' => 'Baru', 'disposed' => 'Didisposisi', 'archived' => 'Diarsipkan']"
            :selected="$letter->status ?? 'new'" placeholder="false" hint="Status berubah otomatis saat disposisi diberikan." />
    </div>

    <div class="col-12">
        <x-form.input name="subject" label="Perihal" :value="$letter->subject ?? ''" required placeholder="mis. Undangan rapat koordinasi lembaga" />
    </div>

    <div class="col-12">
        <x-form.textarea name="description" label="Ringkasan Isi Surat" :rows="4" :value="$letter->description ?? ''"
            placeholder="Ringkasan singkat isi surat untuk keperluan arsip." />
    </div>

    <div class="col-12">
        <x-form.file name="file" label="Lampiran Surat (scan/PDF)" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
            hint="Maks. 5 MB. Berkas disimpan di penyimpanan internal dan hanya dapat diunduh lewat halaman ini." />
        @if (! empty($letter?->file_path))
            <div class="small text-muted mt-1">
                Berkas tersimpan di arsip internal.
                <a href="{{ route('admin.letters.incoming.show', ['letter' => $letter, 'unduh' => 1]) }}" class="text-decoration-none">Unduh lampiran</a>
            </div>
        @endif
    </div>
</div>
