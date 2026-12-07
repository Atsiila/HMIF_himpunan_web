@php
    /** @var \App\Models\Task $task */
    $task = $task ?? new \App\Models\Task(['column' => 'todo', 'priority' => 'medium']);
@endphp

<div class="row g-3">
    <div class="col-12">
        <x-form.input name="title" label="Judul Tugas" :value="$task->title" required placeholder="Contoh: Susun proposal kegiatan" />
    </div>
    <div class="col-12">
        <x-form.textarea name="description" label="Deskripsi" :value="$task->description" rows="3" />
    </div>
    <div class="col-12 col-md-6">
        <x-form.select name="program_id" label="Program Kerja" :options="$programs->pluck('name', 'id')" :selected="$task->program_id" placeholder="— Tanpa program —" />
    </div>
    <div class="col-12 col-md-6">
        <x-form.select name="department_id" label="Departemen" :options="$departments->pluck('name', 'id')" :selected="$task->department_id" placeholder="— Tanpa departemen —" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.select name="assigned_to" label="Penanggung Jawab" :options="$members->pluck('full_name', 'id')" :selected="$task->assigned_to" placeholder="— Belum ditugaskan —" />
    </div>
    <div class="col-12 col-md-4">
        <x-form.select name="priority" label="Prioritas" :options="$priorities" :selected="$task->priority ?: 'medium'" :placeholder="false" required />
    </div>
    <div class="col-12 col-md-4">
        <x-form.select name="column" label="Kolom" :options="collect($columns)->map(fn ($c) => $c[0])" :selected="$task->column ?: 'todo'" :placeholder="false" required />
    </div>
    <div class="col-12 col-md-4">
        <x-form.input name="due_date" label="Batas Waktu" type="date" :value="$task->due_date?->format('Y-m-d')" />
    </div>
</div>
