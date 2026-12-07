<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Task;
use App\Models\TaskLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Papan tugas pribadi: hanya task yang `tasks.assigned_to` = anggota ini.
 */
class MemberTaskController extends Controller
{
    /** Kanban order; a member may only move a task forward, one column at a time. */
    public const COLUMNS = ['todo', 'in_progress', 'review', 'done'];

    public const COLUMN_LABELS = [
        'todo' => 'Akan Dikerjakan',
        'in_progress' => 'Sedang Dikerjakan',
        'review' => 'Perlu Diperiksa',
        'done' => 'Selesai',
    ];

    public function index(Request $request): View
    {
        $member = $this->member($request);

        $tasks = Task::query()
            ->where('assigned_to', $member->getKey())
            ->with(['program:id,name', 'event:id,title', 'creator:id,name'])
            ->orderBy('sort_order')
            ->orderByDesc('due_date')
            ->get();

        $board = collect(self::COLUMNS)->mapWithKeys(fn (string $column) => [
            $column => $tasks->where('column', $column)->sortBy(fn (Task $t) => $t->due_date ? Carbon::parse($t->due_date)->timestamp : PHP_INT_MAX)->values(),
        ]);

        return view('member.tasks.index', [
            'board' => $board,
            'labels' => self::COLUMN_LABELS,
            'total' => $tasks->count(),
            'open' => $tasks->where('column', '!=', 'done')->count(),
            'overdue' => $tasks->where('column', '!=', 'done')
                ->filter(fn (Task $t) => $t->due_date && Carbon::parse($t->due_date)->isBefore(today()))
                ->count(),
        ]);
    }

    public function updateStatus(Request $request, Task $task): RedirectResponse
    {
        $member = $this->member($request);

        // Ownership first: a member may never touch somebody else's task.
        abort_unless((int) $task->assigned_to === (int) $member->getKey(), 403, 'Tugas ini bukan milik Anda.');

        $validated = $request->validate([
            'column' => ['required', Rule::in(self::COLUMNS)],
        ]);

        $from = $task->column;
        $to = $validated['column'];

        if ($from === $to) {
            return back()->with('success', 'Status tugas tidak berubah.');
        }

        $fromIndex = array_search($from, self::COLUMNS, true);
        $toIndex = array_search($to, self::COLUMNS, true);

        if ($toIndex <= $fromIndex) {
            return back()->with('error', 'Tugas hanya boleh digerakkan maju: ' . $this->nextLabel($from) . ' → ' . self::COLUMN_LABELS[$to] . ' belum diizinkan.');
        }

        if ($toIndex - $fromIndex !== 1) {
            return back()->with('error', 'Pindahkan tugas satu kolom ke depan (' . $this->nextLabel($from) . ').');
        }

        $task->update([
            'column' => $to,
            'completed_at' => $to === 'done' ? Carbon::now() : $task->completed_at,
        ]);

        TaskLog::create([
            'task_id' => $task->getKey(),
            'user_id' => $request->user()->getKey(),
            'from_column' => $from,
            'to_column' => $to,
        ]);

        audit('update', 'Memindahkan tugas "' . $task->title . '" dari {$from} ke {$to}', $task);

        return back()->with('success', 'Status tugas diperbarui menjadi ' . self::COLUMN_LABELS[$to] . '.');
    }

    // ------------------------------------------------------------------ helpers

    private function member(Request $request): Member
    {
        $member = $request->user()->member;

        abort_if(! $member, 403, 'Akun Anda belum tertaut dengan data anggota HMIF. Hubungi Sekretaris.');

        return $member;
    }

    private function nextLabel(string $from): string
    {
        $next = self::COLUMNS[array_search($from, self::COLUMNS, true) + 1] ?? null;

        return $next ? self::COLUMN_LABELS[$next] : 'tidak ada kolom berikutnya';
    }
}
