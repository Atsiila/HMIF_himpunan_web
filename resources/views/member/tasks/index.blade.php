@extends('layouts.member')

@section('title', 'Tugas Saya')
@section('page_title', 'Papan Tugas')

@section('content')
    <x-admin.header title="Tugas Saya"
        subtitle="Tugas yang ditunjuk untuk Anda pada periode berjalan. Pindahkan satu kolom ke depan sesuai progres." />

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-admin.stat label="Total Tugas" :value="$total" icon="bi-list-task" tone="navy" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Masih Berjalan" :value="$open" icon="bi-hourglass-split" tone="primary" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Lewat Tenggat" :value="$overdue" icon="bi-exclamation-triangle" tone="danger" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Selesai" :value="$board['done']->count()" icon="bi-check2-circle" tone="success" /></div>
    </div>

    <div class="kanban-board">
        @foreach ($labels as $column => $label)
            @php $tasks = $board[$column]; @endphp
            <div class="kanban-column">
                <div class="kanban-col-head">
                    <span>{{ $label }}</span>
                    <span class="badge badge-soft-info">{{ $tasks->count() }}</span>
                </div>

                <div class="kanban-cards">
                    @forelse ($tasks as $task)
                        @php
                            $columns = array_keys($labels);
                            $index = array_search($task->column, $columns, true);
                            $next = ($index !== false && $index < count($columns) - 1) ? $columns[$index + 1] : null;
                            $isOverdue = $task->due_date && $task->column !== 'done' && $task->due_date->isBefore(today());
                        @endphp
                        <div class="kanban-card">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="fw-semibold small">{{ $task->title }}</div>
                                <x-status-badge :status="$task->priority" :label="$task->priority_label" />
                            </div>

                            @if ($task->description)
                                <p class="small text-secondary mb-2 mt-1">{{ Str::limit($task->description, 90) }}</p>
                            @endif

                            <div class="small text-secondary">
                                @if ($task->due_date)
                                    <span class="{{ $isOverdue ? 'text-danger fw-semibold' : '' }}">
                                        <i class="bi bi-calendar-event me-1"></i>{{ $task->due_date->format('d/m/Y') }}
                                    </span>
                                @else
                                    <i class="bi bi-calendar-x me-1"></i>tanpa tenggat
                                @endif
                            </div>

                            <div class="small text-secondary mt-1">
                                @if ($task->program) <i class="bi bi-diagram-2 me-1"></i>{{ Str::limit($task->program->name, 28) }} @endif
                                @if ($task->event) <i class="bi bi-calendar3 me-1"></i>{{ Str::limit($task->event->title, 24) }} @endif
                            </div>

                            @if ($next)
                                <form method="POST" action="{{ route('member.tasks.status', $task) }}" class="mt-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="column" value="{{ $next }}">
                                    <button type="submit" class="btn btn-sm btn-primary w-100">
                                        <i class="bi bi-arrow-right me-1"></i>Ke {{ $labels[$next] }}
                                    </button>
                                </form>
                            @else
                                <div class="alert alert-success small mb-0 mt-2 py-2">
                                    <i class="bi bi-check2-all me-1"></i>Selesai
                                    @if ($task->completed_at){{ $task->completed_at->format(' · d/m/Y') }}@endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-secondary small fst-italic px-1 py-2">Tidak ada tugas pada kolom ini.</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    <div class="alert alert-light border small mt-4 mb-0">
        <i class="bi bi-info-circle me-1"></i>
        Alur kolom hanya bisa maju: {{ $labels['todo'] }} → {{ $labels['in_progress'] }} → {{ $labels['review'] }} → {{ $labels['done'] }}.
        Setiap perpindahan dicatat pada riwayat tugas.
    </div>
@endsection
