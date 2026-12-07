<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\Program;
use App\Models\Task;
use App\Models\Attachment;
use App\Models\TaskComment;
use App\Models\TaskLog;
use App\Services\FileStorage;
use App\Services\NotificationService;
use App\Support\StatusLabel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskController extends Controller
{
    /** Definisi kolom kanban: key => tone warna. Label diambil dari StatusLabel. */
    private const COLUMN_TONES = [
        'todo' => 'secondary',
        'in_progress' => 'primary',
        'review' => 'warning',
        'done' => 'success',
    ];

    private static function columns(): array
    {
        return collect(self::COLUMN_TONES)
            ->map(fn (string $tone, string $key) => [StatusLabel::text($key), $tone])
            ->all();
    }

    private const PRIORITIES = [
        'low' => 'Rendah',
        'medium' => 'Sedang',
        'high' => 'Tinggi',
        'urgent' => 'Mendesak',
    ];

    public function index(Request $request): View
    {
        $filters = $request->only(['program', 'department', 'assigned', 'priority']);

        $board = [];
        foreach (array_keys(self::COLUMN_TONES) as $column) {
            $board[$column] = $this->buildQuery($filters)
                ->where('column', $column)
                ->orderBy('sort_order')
                ->orderBy('due_date')
                ->limit(200)
                ->get();
        }

        return view('admin.tasks.index', [
            'board' => $board,
            'columns' => self::columns(),
            'filters' => $filters,
            'programs' => Program::orderBy('name')->get(['id', 'name']),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'members' => Member::where('status', 'aktif')->orderBy('full_name')->get(['id', 'full_name']),
            'priorities' => self::PRIORITIES,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.tasks.create', [
            ...$this->formData(),
            'task' => new Task([
                'column' => 'todo',
                'priority' => 'medium',
                'program_id' => $request->integer('program') ?: null,
                'department_id' => $request->integer('department') ?: null,
                'assigned_to' => $request->integer('assigned') ?: null,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateTask($request);
        $data['management_period_id'] = ManagementPeriod::current()?->id;
        $data['created_by'] = $request->user()->id;
        $data['column'] = $data['column'] ?? 'todo';
        $data['sort_order'] = (int) Task::where('column', $data['column'])->max('sort_order') + 1;
        $data['completed_at'] = $data['column'] === 'done' ? now() : null;

        $task = Task::create($data);
        audit('create', "Membuat tugas {$task->title}", $task);

        $this->notifyAssignee($task, 'Tugas baru untuk Anda', $request->user()->name . " menugaskan: {$task->title}");

        return redirect()->route('admin.tasks.show', $task)->with('success', 'Tugas berhasil dibuat.');
    }

    public function show(Task $task): View
    {
        $task->load([
            'program:id,name', 'department:id,name', 'assignee:id,full_name,photo',
            'creator:id,name', 'comments.user:id,name,avatar', 'attachments',
            'logs.user:id,name',
        ]);

        return view('admin.tasks.show', [
            'task' => $task,
            'columns' => self::columns(),
            'priorities' => self::PRIORITIES,
        ]);
    }

    public function edit(Task $task): View
    {
        return view('admin.tasks.edit', ['task' => $task] + $this->formData());
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $data = $this->validateTask($request);
        $oldColumn = $task->column;

        $task->update($data);

        if (($data['column'] ?? $oldColumn) !== $oldColumn) {
            $this->logMove($task, $oldColumn, $data['column'], $request->user()->id);
        }

        audit('update', "Mengubah tugas {$task->title}", $task);

        return redirect()->route('admin.tasks.show', $task)->with('success', 'Tugas berhasil diperbarui.');
    }

    /** PATCH move — dipanggil dari drag & drop board (fetch). */
    public function move(Request $request, Task $task, NotificationService $notifier): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'column' => ['required', 'in:todo,in_progress,review,done'],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);

        $to = $validated['column'];
        $from = $task->column;

        if ($from === $to) {
            return $this->moveResponse($request, $task, true);
        }

        $task->column = $to;
        $task->completed_at = $to === 'done' ? now() : null;

        // Letakkan di posisi baru (default akhir kolom).
        $position = $validated['position'] ?? ((int) Task::where('column', $to)->max('sort_order') + 1);
        $this->reindexColumn($to, $task->id, $position);
        $task->sort_order = $position;
        $task->save();

        $this->logMove($task, $from, $to, $request->user()->id);
        audit('update', "Memindahkan tugas {$task->title} dari {$from} ke {$to}", $task);

        $this->notifyAssignee(
            $task,
            'Status tugas diperbarui',
            $request->user()->name . " memindahkan tugas ke kolom " . self::columns()[$to][0],
            $notifier
        );

        return $this->moveResponse($request, $task);
    }

    public function destroy(Task $task): RedirectResponse
    {
        $title = $task->title;
        $task->delete();
        audit('delete', "Menghapus tugas {$title}", $task);

        return redirect()->route('admin.tasks.index')->with('success', 'Tugas dihapus.');
    }

    // ---------------- Komentar & lampiran ----------------

    public function storeComment(Request $request, Task $task): RedirectResponse
    {
        $validated = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        TaskComment::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return back()->with('success', 'Komentar terkirim.');
    }

    public function storeAttachment(Request $request, Task $task): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'file' => ['required', ...FileStorage::validationRules('document')],
        ]);

        $file = $request->file('file');
        $attachment = $task->attachments()->create([
            'name' => ($validated['name'] ?? null) ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'file_path' => FileStorage::store($file, 'task-attachments', 'document', 'local'),
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        audit('create', "Melampirkan berkas {$attachment->name} pada tugas {$task->title}", $attachment);

        return back()->with('success', 'Lampiran terunggah.');
    }

    public function destroyAttachment(Attachment $attachment): RedirectResponse
    {
        abort_unless($attachment->attachable_type === Task::class, 404);
        FileStorage::delete($attachment->file_path, 'local');
        $name = $attachment->name;
        $attachment->delete();
        audit('delete', "Menghapus lampiran tugas {$name}", $attachment);

        return back()->with('success', 'Lampiran dihapus.');
    }

    /** Berkas lampiran tersimpan di disk private; hanya terbuka lewat rute berjaga ini. */
    public function downloadAttachment(Attachment $attachment): StreamedResponse
    {
        abort_unless($attachment->attachable_type === Task::class, 404);
        $path = $attachment->file_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404, 'Berkas lampiran tidak ditemukan.');

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $filename = Str::slug($attachment->name);
        if ($extension && ! str_ends_with($filename, '.' . $extension)) {
            $filename .= '.' . $extension;
        }

        return Storage::disk('local')->download($path, $filename);
    }

    // ---------------- Helper ----------------

    private function buildQuery(array $filters)
    {
        return Task::query()
            ->with(['assignee:id,full_name,photo', 'program:id,name', 'department:id,name'])
            ->when($filters['program'] ?? null, fn ($q, $v) => $q->where('program_id', $v))
            ->when($filters['department'] ?? null, fn ($q, $v) => $q->where('department_id', $v))
            ->when($filters['assigned'] ?? null, fn ($q, $v) => $q->where('assigned_to', $v))
            ->when($filters['priority'] ?? null, fn ($q, $v) => $q->where('priority', $v));
    }

    private function validateTask(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'assigned_to' => ['nullable', 'exists:members,id'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'column' => ['nullable', 'in:todo,in_progress,review,done'],
            'due_date' => ['nullable', 'date'],
        ]);
    }

    private function formData(): array
    {
        return [
            'programs' => Program::orderBy('name')->get(['id', 'name']),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'members' => Member::where('status', 'aktif')->orderBy('full_name')->get(['id', 'full_name']),
            'columns' => self::columns(),
            'priorities' => self::PRIORITIES,
        ];
    }

    private function logMove(Task $task, string $from, string $to, int $userId): void
    {
        TaskLog::create([
            'task_id' => $task->id,
            'user_id' => $userId,
            'from_column' => $from,
            'to_column' => $to,
        ]);
    }

    /** Susun ulang sort_order satu kolom agar kartu menempati $position. */
    private function reindexColumn(string $column, int $movingId, int $position): void
    {
        $ids = Task::where('column', $column)
            ->where('id', '!=', $movingId)
            ->orderBy('sort_order')
            ->pluck('id')
            ->values();

        $position = max(0, min($position, $ids->count()));
        $ids->splice($position, 0, [$movingId]);

        foreach ($ids as $index => $id) {
            Task::where('id', $id)->update(['sort_order' => $index]);
        }
    }

    private function notifyAssignee(Task $task, string $title, string $body, ?NotificationService $notifier = null): void
    {
        $member = $task->assignee ?? Member::find($task->assigned_to);
        $assigneeUser = $member?->user;

        if (! $assigneeUser) {
            return;
        }

        ($notifier ?? app(NotificationService::class))
            ->push($assigneeUser, $title, $body, route('admin.tasks.show', $task), 'bi-kanban-fill', 'info');
    }

    private function moveResponse(Request $request, Task $task, bool $unchanged = false): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'unchanged' => $unchanged,
                'task' => [
                    'id' => $task->id,
                    'column' => $task->column,
                    'sort_order' => $task->sort_order,
                    'completed_at' => $task->completed_at?->toIso8601String(),
                ],
            ]);
        }

        return back();
    }
}
