@php
    /** @var \App\Models\Event $event */
    $event = $event ?? new \App\Models\Event(['status' => 'upcoming', 'registration_open' => false, 'is_published' => true]);
    $dt = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('Y-m-d\TH:i') : null;
@endphp

<div class="row g-3">
    <div class="col-12">
        <x-form.input name="title" label="Judul Kegiatan" :value="$event->title" required placeholder="Contoh: HMIF Berbagi 2026" />
    </div>
    <div class="col-12">
        <x-form.textarea name="description" label="Deskripsi" :value="$event->description" rows="3" />
    </div>

    <div class="col-12 col-md-6">
        <x-form.input name="location" label="Lokasi" :value="$event->location" placeholder="Contoh: Aula FT Unsyiah" />
    </div>
    <div class="col-12 col-md-3">
        <x-form.select name="program_id" label="Program Terkait" :options="$programs->pluck('name', 'id')" :selected="$event->program_id" placeholder="—" />
    </div>
    <div class="col-12 col-md-3">
        <x-form.select name="department_id" label="Departemen" :options="$departments->pluck('name', 'id')" :selected="$event->department_id" placeholder="—" />
    </div>

    <div class="col-12 col-md-4">
        <x-form.input name="start_at" label="Mulai" type="datetime-local" :value="$dt($event->start_at)" required />
    </div>
    <div class="col-12 col-md-4">
        <x-form.input name="end_at" label="Selesai" type="datetime-local" :value="$dt($event->end_at)" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.select name="status" label="Status" :options="$statuses" :selected="$event->status ?: 'upcoming'" :placeholder="false" required />
    </div>

    <div class="col-12 col-md-4">
        <x-form.input name="capacity" label="Kapasitas Peserta" type="number" min="1" :value="$event->capacity" inputmode="numeric" hint="Kosongkan bila tak dibatasi" />
    </div>
    <div class="col-12 col-md-8">
        <x-form.input name="registration_deadline" label="Batas Pendaftaran" type="datetime-local" :value="$dt($event->registration_deadline)" />
    </div>

    @if ($event->exists)
        <div class="col-12 col-md-8">
            <x-form.input name="qr_secret" label="Rahasia QR" :value="$event->qr_secret" hint="Dipakai memverifikasi QR absensi. Kosongkan untuk mempertahankan yang lama." />
        </div>
    @endif

    <div class="col-12 col-md-4">
        <x-form.file name="cover" label="Gambar Sampul" accept="image/*" :preview="$event->cover ? asset('storage/' . $event->cover) : null" hint="jpg/png/webp, maks 2MB" />
    </div>
    <div class="col-12 col-md-4 d-flex align-items-end">
        <x-form.switch name="registration_open" label="Pendaftaran" text="Buka pendaftaran peserta" :checked="$event->exists ? $event->registration_open : false" />
    </div>
    <div class="col-12 col-md-4 d-flex align-items-end">
        <x-form.switch name="is_published" label="Publikasi" text="Tampilkan di website" :checked="$event->exists ? $event->is_published : true" />
    </div>
</div>
