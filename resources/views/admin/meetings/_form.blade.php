{{-- Formulir bersama rapat (create & edit). --}}
<div class="row g-3">
    <div class="col-12">
        <x-form.input name="title" label="Judul Rapat" :value="$meeting->title ?? ''" required
            placeholder="mis. Rapat Pleno Pengurus (data contoh)" />
    </div>

    <div class="col-12 col-md-4">
        <x-form.input name="scheduled_at" label="Jadwal Pelaksanaan" type="datetime-local" required
            :value="isset($meeting) && $meeting->scheduled_at ? $meeting->scheduled_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.input name="ended_at" label="Selesai (opsional)" type="datetime-local"
            :value="isset($meeting) && $meeting->ended_at ? $meeting->ended_at->format('Y-m-d\TH:i') : ''" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.select name="status" label="Status Rapat" :options="$statusOptions" :selected="$meeting->status ?? 'planned'" required placeholder="false" />
    </div>

    <div class="col-12 col-md-6">
        <x-form.input name="location" label="Lokasi" :value="$meeting->location ?? ''" placeholder="mis. Sekretariat HMIF (data contoh)" />
    </div>
    <div class="col-12 col-md-6">
        <x-form.input name="online_link" label="Tautan Rapat Daring" type="url" :value="$meeting->online_link ?? ''" placeholder="https:// (opsional)" />
    </div>

    <div class="col-12 col-md-4">
        <x-form.select name="department_id" label="Departemen" :options="$departmentOptions" :selected="$meeting->department_id ?? ''" placeholder="Lintas departemen" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.select name="program_id" label="Program Kerja Terkait" :options="$programOptions" :selected="$meeting->program_id ?? ''" placeholder="Tidak terkait" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.select name="management_period_id" label="Periode Kepengurusan" :options="$periodOptions"
            :selected="$meeting->management_period_id ?? ($activePeriodId ?? '')" placeholder="Periode aktif"
            hint="Menandai kepemilikan data pada periode tersebut." />
    </div>

    <div class="col-12">
        <x-form.textarea name="agenda" label="Agenda Pembahasan" :rows="5" :value="$meeting->agenda ?? ''"
            placeholder="1. Pembukaan&#10;2. Laporan program&#10;3. Diskusi&#10;4. Rencana tindak lanjut" />
    </div>
</div>

@if ($mode === 'create')
    <div class="col-12 mt-4">
        <label class="form-label small fw-semibold">Undang Anggota (opsional)</label>
        <div class="border rounded p-2" style="max-height:220px;overflow:auto">
            @forelse ($members as $id => $nama)
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" id="undang{{ $id }}" name="undang[]" value="{{ $id }}">
                    <label class="form-check-label small" for="undang{{ $id }}">{{ $nama }}</label>
                </div>
            @empty
                <div class="small text-muted">Belum ada anggota berstatus aktif.</div>
            @endforelse
        </div>
        <div class="form-text small">Anggota yang dicentang tercatat sebagai peserta berstatus <em>Diundang</em> dan menerima notifikasi di sistem.</div>
    </div>
@endif
