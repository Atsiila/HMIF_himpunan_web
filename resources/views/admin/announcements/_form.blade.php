@php
    /** @var \App\Models\Announcement|null $announcement */
    $announcement = $announcement ?? null;
@endphp

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <x-form.input name="title" label="Judul Pengumuman" required
            :value="$announcement?->title" placeholder="Contoh: Jadwal rapat pleno pekan depan" />

        <x-form.textarea name="content" label="Isi Pengumuman" :value="$announcement?->content" rows="10" required
            hint="Boleh memakai tag sederhana: p, br, strong, em, u, ul/li, blockquote, h3 sampai h5, dan a href. Tag serta atribut di luar daftar itu dibersihkan saat disimpan." />

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <x-form.input name="published_at" label="Diterbitkan / dikirim pada" type="datetime-local"
                    :value="$announcement?->published_at?->format('Y-m-d\TH:i')"
                    hint="Kosongkan agar dikirim sekarang. Kolom ini yang menandai waktu pengiriman (tabel tidak memiliki kolom sent_at)." />
            </div>
            <div class="col-12 col-md-6">
                <x-form.input name="expires_at" label="Berlaku sampai" type="datetime-local"
                    :value="$announcement?->expires_at?->format('Y-m-d\TH:i')"
                    hint="Setelah tanggal ini pengumuman hilang dari area anggota." />
            </div>
        </div>

        <x-form.file name="attachment" label="Lampiran (opsional)" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
            :preview="$announcement?->attachment ? asset('storage/'.$announcement->attachment) : null"
            hint="Maks. 5 MB. Format: pdf, doc, xls, ppt." />
    </div>

    <div class="col-12 col-lg-4">
        <x-admin.card title="Sasaran &amp; Prioritas">
            <x-form.select name="audience" label="Sasaran Audiens" :options="$audiences"
                :selected="$announcement?->audience ?? 'all'" required data-audience-select />

            <div data-audience-field="departemen" class="d-none">
                <x-form.select name="department_id" label="Departemen" :options="$departments"
                    :selected="$announcement?->department_id" hint="Anggota yang menempati jabatan di departemen ini (termasuk divisinya)." />
            </div>

            <div data-audience-field="divisi" class="d-none">
                <x-form.select name="division_id" label="Divisi" :options="$divisions"
                    :selected="$announcement?->division_id" />
            </div>

            <div data-audience-field="angkatan" class="d-none">
                <x-form.select name="batch" label="Angkatan" :options="$batches"
                    :selected="$announcement?->batch"
                    hint="Dicocokkan dengan kolom members.batch." />
            </div>

            <x-form.select name="priority" label="Prioritas" :options="$priorities"
                :selected="$announcement?->priority ?? 'normal'" required placeholder="false" />

            <div class="alert alert-info small mb-0 mt-3">
                <i class="bi bi-info-circle me-1"></i>
                Saat pengumuman disimpan, notifikasi dikirim ke akun sasaran dan tercatat pada
                <strong>notifications</strong>. Daftar pembaca muncul di halaman detail pengumuman.
            </div>
        </x-admin.card>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const select = document.querySelector('[data-audience-select]');
        if (!select) return;

        const sync = () => {
            document.querySelectorAll('[data-audience-field]').forEach((box) => {
                const active = box.dataset.audienceField === select.value;
                box.classList.toggle('d-none', !active);
                box.querySelectorAll('select, input').forEach((field) => { field.disabled = !active; });
            });
        };

        select.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
