@extends('layouts.admin')

@section('title', 'Papan Tugas')
@section('page_title', 'Tugas (Kanban)')

@section('content')
    @php $canManage = auth()->user()->hasPermission('tasks.manage'); @endphp
    <x-admin.header title="Papan Tugas" :subtitle="$canManage ? 'Seret kartu antar kolom untuk memindahkan status' : 'Hanya melihat: pemindahan status butuh hak kelola tugas'">
        @slot('actions')
            @permission('tasks.manage')
                <a href="{{ route('admin.tasks.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Tambah Tugas</a>
            @endpermission
        @endslot
    </x-admin.header>

    {{-- Filter --}}
    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-6 col-md-3"><x-form.select name="program" label="Program" :options="$programs->pluck('name', 'id')" :selected="$filters['program'] ?? null" placeholder="Semua" col="mb-0" data-auto-submit /></div>
            <div class="col-6 col-md-3"><x-form.select name="department" label="Departemen" :options="$departments->pluck('name', 'id')" :selected="$filters['department'] ?? null" placeholder="Semua" col="mb-0" data-auto-submit /></div>
            <div class="col-6 col-md-3"><x-form.select name="assigned" label="Penanggung Jawab" :options="$members->pluck('full_name', 'id')" :selected="$filters['assigned'] ?? null" placeholder="Semua" col="mb-0" data-auto-submit /></div>
            <div class="col-6 col-md-3"><x-form.select name="priority" label="Prioritas" :options="$priorities" :selected="$filters['priority'] ?? null" placeholder="Semua" col="mb-0" data-auto-submit /></div>
            <div class="col-12 mt-2"><a href="{{ route('admin.tasks.index') }}" class="btn btn-sm btn-light">Reset Filter</a></div>
        </form>
    </x-admin.card>

    {{-- Papan Kanban --}}
    <div class="kanban-board">
        @foreach ($columns as $key => [$label, $tone])
            <div class="kanban-column" data-column="{{ $key }}">
                <div class="kanban-col-head">
                    <span>{{ $label }}</span>
                    <span class="badge badge-soft-{{ $tone }} column-count" data-count-for="{{ $key }}">{{ $board[$key]->count() }}</span>
                </div>
                <div class="kanban-cards">
                    @forelse ($board[$key] as $task)
                        <div class="kanban-card" draggable="{{ $canManage ? 'true' : 'false' }}" data-task-id="{{ $task->id }}" data-move-url="{{ route('admin.tasks.move', $task) }}">
                            <a href="{{ route('admin.tasks.show', $task) }}" class="text-decoration-none d-block fw-semibold small text-dark mb-1">{{ $task->title }}</a>
                            @if ($task->program)
                                <div class="text-muted" style="font-size:.72rem"><i class="bi bi-list-check me-1"></i>{{ Str::limit($task->program->name, 28) }}</div>
                            @endif
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="badge badge-soft-{{ ['low' => 'secondary', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger'][$task->priority] }} kanban-badge">
                                    {{ $priorities[$task->priority] }}
                                </span>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($task->due_date)
                                        <span class="small {{ $task->due_date->isPast() && $key !== 'done' ? 'text-danger fw-semibold' : 'text-muted' }}" style="font-size:.72rem">
                                            <i class="bi bi-calendar-event"></i> {{ $task->due_date->format('d/m') }}
                                        </span>
                                    @endif
                                    <span class="avatar-circle" style="width:26px;height:26px;font-size:.65rem;" title="{{ $task->assignee?->full_name }}">
                                        {{ $task->assignee ? Str::of($task->assignee->full_name)->substr(0, 2)->upper() : '—' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small text-center py-3 empty-hint">Tidak ada tugas</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const columnLabels = @json(collect($columns)->map(fn ($c) => $c[0])->all());
    let dragged = null;

    function refreshCounts() {
        document.querySelectorAll('.kanban-column').forEach(function (col) {
            const key = col.dataset.column;
            const count = col.querySelectorAll('.kanban-card').length;
            const badge = col.querySelector('.column-count');
            if (badge) badge.textContent = count;
            col.querySelector('.empty-hint')?.remove();
            if (count === 0 && !col.querySelector('.kanban-cards .empty-hint')) {
                const hint = document.createElement('div');
                hint.className = 'text-muted small text-center py-3 empty-hint';
                hint.textContent = 'Tidak ada tugas';
                col.querySelector('.kanban-cards').appendChild(hint);
            }
        });
    }

    function getDragAfterElement(container, y) {
        const els = [...container.querySelectorAll('.kanban-card:not(.dragging)')];
        return els.reduce(function (closest, child) {
            const box = child.getBoundingClientRect();
            const offset = y - box.top - box.height / 2;
            if (offset < 0 && offset > closest.offset) return { offset: offset, element: child };
            return closest;
        }, { offset: Number.NEGATIVE_INFINITY, element: null }).element;
    }

    document.querySelectorAll('.kanban-card').forEach(function (card) {
        card.addEventListener('dragstart', function () {
            dragged = card;
            card.classList.add('dragging');
        });
        card.addEventListener('dragend', function () {
            card.classList.remove('dragging');
            dragged = null;
            document.querySelectorAll('.kanban-column').forEach((c) => c.classList.remove('drag-over'));
            refreshCounts();
        });
    });

    document.querySelectorAll('.kanban-column').forEach(function (col) {
        const cards = col.querySelector('.kanban-cards');

        col.addEventListener('dragover', function (e) {
            e.preventDefault();
            if (!dragged) return;
            col.classList.add('drag-over');
            const after = getDragAfterElement(cards, e.clientY);
            if (after == null) cards.appendChild(dragged);
            else cards.insertBefore(dragged, after);
        });

        col.addEventListener('dragleave', function (e) {
            if (!col.contains(e.relatedTarget)) col.classList.remove('drag-over');
        });

        col.addEventListener('drop', function (e) {
            e.preventDefault();
            col.classList.remove('drag-over');
            if (!dragged) return;
            const card = dragged;
            const column = col.dataset.column;
            const position = [...cards.querySelectorAll('.kanban-card')].indexOf(card);
            sendMove(card, column, position);
        });
    });

    async function sendMove(card, column, position) {
        const before = card.dataset.prevColumn;
        card.dataset.prevColumn = column;
        const badge = card.querySelector('.kanban-badge');
        if (badge) badge.textContent = columnLabels[column] || column;
        try {
            const res = await fetch(card.dataset.moveUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ column: column, position: position }),
            });
            if (!res.ok) throw new Error('request failed');
        } catch (err) {
            card.dataset.prevColumn = before;
            window.hmifSwal.fire('Gagal', 'Tidak dapat memindahkan tugas. Memuat ulang papan…', 'error')
                .then(() => location.reload());
        }
    }
})();
</script>
@endpush
