<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Division;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Services\FileStorage;
use App\Services\NotificationService;
use App\Support\AudienceResolver;
use App\Support\Html;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Internal announcements (Pengumuman internal).
 *
 * The schema has no `sent_at`/`status` column on `announcements`: the moment the
 * push happened is recorded by `published_at`, and the individual deliveries live
 * in `notifications`, while per-reader acknowledgement lives in `announcement_reads`.
 */
class AnnouncementController extends Controller
{
    public const AUDIENCES = [
        'all' => 'Seluruh akun',
        'pengurus' => 'Pengurus (jabatan aktif)',
        'anggota' => 'Seluruh anggota',
        'departemen' => 'Satu departemen',
        'divisi' => 'Satu divisi',
        'angkatan' => 'Satu angkatan',
    ];

    public const PRIORITIES = [
        'normal' => 'Normal',
        'important' => 'Penting',
        'urgent' => 'Mendesak',
    ];

    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request): View
    {
        $query = Announcement::query()
            ->with('reader:id,name')
            ->withCount('reads')
            ->latest('published_at');

        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('content', 'like', "%{$search}%"));
        }

        foreach (['audience', 'priority'] as $filter) {
            if ($value = $request->query($filter)) {
                $query->where($filter, $value);
            }
        }

        if ($request->query('belum_dibaca')) {
            $query->whereDoesntHave('reads');
        }

        return view('admin.announcements.index', [
            'announcements' => $query->paginate(10)->withQueryString(),
            'audiences' => self::AUDIENCES,
            'priorities' => self::PRIORITIES,
            'totalReads' => DB::table('announcement_reads')->count(),
            'urgentTotal' => Announcement::query()->where('priority', 'urgent')->count(),
            'noReaderTotal' => Announcement::query()->doesntHave('reads')->count(),
            'departmentNames' => Department::query()->pluck('name', 'id')->all(),
            'divisionNames' => Division::query()->pluck('name', 'id')->all(),
        ]);
    }

    public function create(): View
    {
        return view('admin.announcements.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $attachmentPath = null;

        if ($request->hasFile('attachment')) {
            $attachmentPath = FileStorage::store($request->file('attachment'), 'pengumuman', 'document');
        }

        $announcement = Announcement::create([
            ...$data['attributes'],
            'attachment' => $attachmentPath,
            'created_by' => $request->user()->getKey(),
        ]);

        $recipients = AudienceResolver::usersFor($announcement);
        $sent = $this->notifications->push(
            $recipients,
            $announcement->title,
            Html::toText($announcement->content, 140),
            route('member.announcements') . '#announcement-' . $announcement->getKey(),
            'bi-megaphone',
            $announcement->priority === 'normal' ? 'info' : $announcement->priority
        );

        audit('create', 'Menerbitkan pengumuman internal: ' . $announcement->title, $announcement);

        return redirect()
            ->route('admin.announcements.show', $announcement)
            ->with('success', "Pengumuman tersimpan dan dikirim ke {$sent} penerima.");
    }

    public function show(Announcement $announcement): View
    {
        $announcement->load(['reader:id,name', 'reads.user:id,name,email']);

        return view('admin.announcements.show', [
            'announcement' => $announcement,
            'audiences' => self::AUDIENCES,
            'totalRecipients' => AudienceResolver::usersFor($announcement)->count(),
            'targetLabel' => $this->targetLabel($announcement),
        ]);
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.edit', ['announcement' => $announcement] + $this->formData());
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $data = $this->validateData($request);
        $payload = $data['attributes'];

        if ($request->hasFile('attachment')) {
            FileStorage::delete($announcement->attachment);
            $payload['attachment'] = FileStorage::store($request->file('attachment'), 'pengumuman', 'document');
        }

        $announcement->update($payload);

        audit('update', 'Mengubah pengumuman: ' . $announcement->title, $announcement);

        return redirect()->route('admin.announcements.show', $announcement)->with('success', 'Pengumuman diperbarui.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        FileStorage::delete($announcement->attachment);
        $announcement->delete();

        audit('delete', 'Menghapus pengumuman: ' . $announcement->title, $announcement);

        return redirect()->route('admin.announcements.index')->with('success', 'Pengumuman dihapus.');
    }

    /**
     * Validate and normalise the form. `content` is cleaned with the Html
     * allow-list before it touches the database, so the stored value is safe
     * to render as markup.
     *
     * @return array{attributes: array<string, mixed>}
     */
    private function validateData(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:60000'],
            'priority' => ['required', 'in:' . implode(',', array_keys(self::PRIORITIES))],
            'audience' => ['required', 'in:' . implode(',', array_keys(self::AUDIENCES))],
            'department_id' => ['nullable', 'integer', 'exists:departments,id', 'required_if:audience,departemen'],
            'division_id' => ['nullable', 'integer', 'exists:divisions,id', 'required_if:audience,divisi'],
            'batch' => ['nullable', 'digits:4', 'between:1990,2100', 'required_if:audience,angkatan'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:published_at'],
            'attachment' => array_merge(['nullable', 'file'], FileStorage::validationRules('document')),
        ]);

        $audience = $validated['audience'];

        return [
            'attributes' => [
                'title' => $validated['title'],
                'content' => Html::sanitize($validated['content']),
                'priority' => $validated['priority'],
                'audience' => $audience,
                'department_id' => $audience === 'departemen' ? $validated['department_id'] : null,
                'division_id' => $audience === 'divisi' ? $validated['division_id'] : null,
                'batch' => $audience === 'angkatan' ? $validated['batch'] : null,
                'published_at' => Carbon::parse($validated['published_at'] ?? now()),
                'expires_at' => filled($validated['expires_at'] ?? null) ? Carbon::parse($validated['expires_at']) : null,
            ],
        ];
    }

    /** Human readable description of who the announcement is addressed to. */
    private function targetLabel(Announcement $announcement): string
    {
        return match ($announcement->audience) {
            'all' => self::AUDIENCES['all'],
            'pengurus' => self::AUDIENCES['pengurus'],
            'anggota' => self::AUDIENCES['anggota'],
            'departemen' => 'Departemen: ' . (Department::find($announcement->department_id)?->name ?? '—'),
            'divisi' => 'Divisi: ' . (Division::find($announcement->division_id)?->name ?? '—'),
            'angkatan' => 'Angkatan ' . $announcement->batch,
            default => (string) $announcement->audience,
        };
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        $period = ManagementPeriod::current();

        return [
            'audiences' => self::AUDIENCES,
            'priorities' => self::PRIORITIES,
            'departments' => Department::query()
                ->when($period, fn ($q) => $q->where('management_period_id', $period->getKey()))
                ->orderBy('name')->pluck('name', 'id')->all(),
            'divisions' => Division::query()
                ->when($period, fn ($q) => $q->where('management_period_id', $period->getKey()))
                ->orderBy('name')->pluck('name', 'id')->all(),
            'batches' => Member::query()->distinct()->orderBy('batch')->pluck('batch')->mapWithKeys(
                fn ($batch) => [$batch => (string) $batch]
            )->all(),
        ];
    }
}
