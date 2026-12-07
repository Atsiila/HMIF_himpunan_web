<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\Department;
use App\Models\Division;
use App\Models\FinanceTransaction;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\Program;
use App\Models\Attachment;
use App\Models\ProgramReport;
use App\Services\FileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProgramController extends Controller
{
    /** Nilai enum status program beserta label Indonesia untuk dropdown/filter. */
    private const STATUSES = [
        'planned' => 'Direncanakan',
        'running' => 'Berjalan',
        'finished' => 'Selesai',
        'postponed' => 'Ditunda',
        'canceled' => 'Dibatalkan',
    ];

    public function index(Request $request): View
    {
        $period = ManagementPeriod::current();

        $programs = Program::query()
            ->with(['department:id,name', 'pic:id,full_name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('department'), fn ($q) => $q->where('department_id', $request->department))
            ->when($request->filled('pic'), fn ($q) => $q->where('pic_member_id', $request->pic))
            ->when($request->filled('q'), fn ($q) => $q->where(function ($sub) use ($request) {
                $term = '%' . $request->q . '%';
                $sub->where('name', 'like', $term)->orWhere('code', 'like', $term);
            }))
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('admin.programs.index', [
            'programs' => $programs,
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'members' => Member::where('status', 'aktif')->orderBy('full_name')->get(['id', 'full_name']),
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(): View
    {
        return view('admin.programs.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateProgram($request);
        $data['management_period_id'] = ManagementPeriod::current()?->id;
        $data['slug'] = $this->uniqueSlug($data['name']);
        $data['code'] = $request->filled('code') ? Str::upper($request->code) : $this->nextCode();

        if ($request->hasFile('image')) {
            $data['image'] = FileStorage::store($request->file('image'), 'programs', 'image', 'public');
        }

        $program = Program::create($data);
        audit('create', "Membuat program kerja {$program->name}", $program);

        return redirect()->route('admin.programs.show', $program)->with('success', 'Program kerja berhasil dibuat.');
    }

    public function show(Program $program): View
    {
        $program->load([
            'department:id,name', 'division:id,name', 'pic:id,full_name,photo', 'period:id,name',
            'documents', 'reports.author', 'tasks' => fn ($q) => $q->select('id', 'program_id', 'column', 'title'),
            'events:id,program_id,title,start_at,status',
        ]);

        $budgets = Budget::with('realizations')
            ->where('program_id', $program->id)
            ->get();

        $transactions = collect();
        if (auth()->user()->hasPermission('finance.view')) {
            $transactions = FinanceTransaction::approved()
                ->where('program_id', $program->id)
                ->orderBy('transaction_date')
                ->get();
        }

        $realizationTotal = (float) $program->realization;
        if ($transactions->isNotEmpty()) {
            $realizationTotal = (float) $transactions->where('type', 'expense')->sum('amount');
        }

        return view('admin.programs.show', compact('program', 'budgets', 'transactions', 'realizationTotal'));
    }

    public function edit(Program $program): View
    {
        return view('admin.programs.edit', ['program' => $program] + $this->formData());
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        $data = $this->validateProgram($request, $program);

        if ($request->filled('name') && $request->name !== $program->name) {
            $data['slug'] = $this->uniqueSlug($request->name, $program->id);
        }

        if ($request->hasFile('image')) {
            if ($program->image) {
                FileStorage::delete($program->image, 'public');
            }
            $data['image'] = FileStorage::store($request->file('image'), 'programs', 'image', 'public');
        }

        $program->update($data);
        audit('update', "Mengubah program kerja {$program->name}", $program);

        return redirect()->route('admin.programs.show', $program)->with('success', 'Program kerja berhasil diperbarui.');
    }

    public function progress(Request $request, Program $program): RedirectResponse
    {
        $validated = $request->validate([
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'progress_note' => ['nullable', 'string', 'max:500'],
        ]);

        $program->update(['progress' => $validated['progress']]);

        $note = $validated['progress_note'] ?? '';
        audit('update', "Progres program {$program->name} menjadi {$validated['progress']}%"
            . ($note ? " — {$note}" : ''), $program);

        return back()->with('success', 'Progres program berhasil diperbarui.');
    }

    public function destroy(Program $program): RedirectResponse
    {
        $program->delete();
        audit('delete', "Menghapus program kerja {$program->name}", $program);

        return redirect()->route('admin.programs.index')->with('success', 'Program kerja dihapus (arsip).');
    }

    // ---------------- Dokumen ----------------

    public function storeDocument(Request $request, Program $program): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'file' => ['required', ...FileStorage::validationRules('document')],
        ]);

        $file = $request->file('file');
        $path = FileStorage::store($file, 'program-documents', 'document', 'local');

        $document = $program->documents()->create([
            'name' => ($validated['name'] ?? null) ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        audit('create', "Mengunggah dokumen {$document->name} untuk program {$program->name}", $document);

        return back()->with('success', 'Dokumen berhasil diunggah.');
    }

    public function destroyDocument(Attachment $document): RedirectResponse
    {
        abort_unless($document->attachable_type === Program::class, 404);
        FileStorage::delete($document->file_path, 'local');
        $name = $document->name;
        $document->delete();
        audit('delete', "Menghapus dokumen program {$name}", $document);

        return back()->with('success', 'Dokumen dihapus.');
    }

    /** Berkas dokumen program ada di disk private; hanya bisa dibuka lewat rute ini. */
    public function downloadDocument(Attachment $document): StreamedResponse
    {
        abort_unless($document->attachable_type === Program::class, 404);
        return $this->servePrivateFile($document->file_path, $document->name);
    }

    // ---------------- Laporan ----------------

    public function storeReport(Request $request, Program $program): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'file' => ['nullable', ...FileStorage::validationRules('document')],
        ]);

        $path = null;
        if ($request->hasFile('file')) {
            $path = FileStorage::store($request->file('file'), 'program-reports', 'document', 'local');
        }

        $report = ProgramReport::create([
            'program_id' => $program->id,
            'title' => $validated['title'],
            'content' => $validated['content'] ?? null,
            'file_path' => $path,
            'created_by' => $request->user()->id,
        ]);

        audit('create', "Menyusun laporan {$report->title} untuk program {$program->name}", $report);

        return back()->with('success', 'Laporan program tersimpan.');
    }

    public function destroyReport(ProgramReport $report): RedirectResponse
    {
        if ($report->file_path) {
            FileStorage::delete($report->file_path, 'local');
        }
        $title = $report->title;
        $report->delete();
        audit('delete', "Menghapus laporan program {$title}", $report);

        return back()->with('success', 'Laporan dihapus.');
    }

    public function downloadReport(ProgramReport $report): StreamedResponse
    {
        return $this->servePrivateFile($report->file_path, $report->title);
    }

    // ---------------- Helper ----------------

    /** Menyajikan berkas dari disk private (storage/app/private) lewat rute terjaga. */
    private function servePrivateFile(?string $path, string $label): StreamedResponse
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404, 'Berkas tidak ditemukan di penyimpanan.');

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $name = Str::slug($label);
        if ($extension && ! str_ends_with($name, '.' . $extension)) {
            $name .= '.' . $extension;
        }

        return Storage::disk('local')->download($path, $name);
    }

    private function validateProgram(Request $request, ?Program $program = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:40'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'pic_member_id' => ['nullable', 'exists:members,id'],
            'description' => ['nullable', 'string'],
            'targets' => ['nullable', 'string'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'realization' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:planned,running,finished,postponed,canceled'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_published' => ['boolean'],
            'image' => ['nullable', ...FileStorage::validationRules('image')],
        ]);
    }

    private function formData(): array
    {
        $period = ManagementPeriod::current();

        return [
            'departments' => $period
                ? Department::where('management_period_id', $period->id)->orderBy('name')->get(['id', 'name'])
                : Department::orderBy('name')->get(['id', 'name']),
            'divisions' => $period
                ? Division::where('management_period_id', $period->id)->orderBy('name')->get(['id', 'name', 'department_id'])
                : Division::orderBy('name')->get(['id', 'name', 'department_id']),
            'members' => Member::where('status', 'aktif')->orderBy('full_name')->get(['id', 'full_name']),
            'statuses' => self::STATUSES,
            'period' => $period,
        ];
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;
        while (Program::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . ++$i;
        }

        return $slug;
    }

    private function nextCode(): string
    {
        $next = Program::withTrashed()->count() + 1;

        return 'PRG-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
