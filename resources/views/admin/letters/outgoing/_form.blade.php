{{-- Formulir bersama surat keluar (create & edit). --}}
@php
    $terkunci = isset($letter) && $letter->status !== 'draft';
@endphp

<div class="row g-3">
    <div class="col-12 col-md-6">
        <x-form.input name="recipient" label="Tujuan Surat" :value="$letter->recipient ?? ''" required
            placeholder="mis. Dinas Pendidikan Daerah (data contoh)" />
    </div>
    <div class="col-12 col-md-6">
        @if ($terkunci)
            <div class="mb-3">
                <label class="form-label small fw-semibold">Kategori Surat <span class="text-danger">*</span></label>
                <div class="form-control bg-light" style="pointer-events:none">{{ $letter->category?->name ?? '—' }}</div>
                <div class="form-text small">Nomor surat sudah terbit, kategori tidak dapat diubah lagi.</div>
            </div>
        @else
            <x-form.select name="letter_category_id" label="Kategori Surat" :options="$categories" :selected="$letter->letter_category_id ?? ''" required
                placeholder="Pilih kategori (menentukan kode pada nomor surat)" />
        @endif
    </div>

    <div class="col-12 col-md-4">
        @if ($terkunci)
            <div class="mb-3">
                <label class="form-label small fw-semibold">Tanggal Surat</label>
                <div class="form-control bg-light" style="pointer-events:none">{{ $letter->letter_date?->translatedFormat('d F Y') }}</div>
            </div>
        @else
            <x-form.input name="letter_date" label="Tanggal Surat" type="date"
                :value="isset($letter) && $letter->letter_date ? $letter->letter_date->format('Y-m-d') : now()->toDateString()" required
                hint="Bulan & tahun pada nomor otomatis mengikuti tanggal ini." />
        @endif
    </div>
    <div class="col-12 col-md-4">
        <x-form.select name="program_id" label="Terkait Program Kerja" :options="$programs" :selected="$letter->program_id ?? ''" placeholder="Tidak terkait" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.select name="signed_by" label="Penanda Tangan" :options="$members" :selected="$letter->signed_by ?? ''"
            placeholder="Belum ditentukan" hint="Anggota yang bertanda tangan pada lembar surat." />
    </div>

    <div class="col-12">
        <x-form.input name="subject" label="Perihal" :value="$letter->subject ?? ''" required placeholder="mis. Permohonan narasumber workshop" />
    </div>

    <div class="col-12">
        <x-form.textarea name="body" label="Isi Surat" :rows="10" :value="$letter->body ?? ''"
            placeholder="Tulis isi surat di sini. Baris baru akan tampil sama seperti saat dicetak."
            hint="Isi ini yang dicetak pada lembar PDF, jadi tidak perlu dilampirkan berkas terpisah." />
    </div>

    <div class="col-12">
        <x-form.file name="file" label="Lampiran Tambahan (opsional)" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
            hint="Berkas disimpan di penyimpanan internal, hanya bisa diunduh dari halaman surat." />
        @if (! empty($letter?->file_path))
            <div class="small text-muted mt-1">
                Berkas tersimpan di arsip internal.
                <a href="{{ route('admin.letters.outgoing.show', ['letter' => $letter, 'unduh' => 1]) }}" class="text-decoration-none">Unduh lampiran</a>
            </div>
        @endif
    </div>
</div>
