<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\ManagementPeriod;
use App\Models\Meeting;
use App\Models\Attachment;
use App\Models\MeetingMinute;
use App\Models\MeetingParticipant;
use App\Models\Member;
use App\Models\Program;
use App\Services\FileStorage;
use App\Services\NotificationService;
use App\Support\StatusLabel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Rapat: agenda, kepesertaan, absensi, notulen, dan lampiran.
 * Lampiran rapat disimpan di disk 'local' dan disajikan lewat show() dengan
 * penanda ?lampiran=, sehingga tidak pernah terbuka sebagai URL publik.
 */
class MeetingController extends Controller
{
    private const DISK = 'local';

    private const STATUS = ['planned', 'ongoing', 'done', 'canceled'];

    private const PARTICIPANT_STATUS = ['invited', 'confirmed', 'attended', 'absent'];

    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request)
    {
        $query = Meeting::query()->with(['department', 'participants'])->withExists('minutes as has_minutes');

        $this->applyFilters($query, $request);

        return view('admin.meetings.index', [
            'meetings' => $query->orderByDesc('scheduled_at')->paginate(10)->withQueryString(),
            'departmentOptions' => Department::query()->orderBy('name')->pluck('name', 'id')->all(),
            'periodOptions' => ManagementPeriod::query()->orderByDesc('year_start')->pluck('name', 'id')->all(),
            'statusOptions' => array_combine(self::STATUS, array_map([StatusLabel::class, 'text'], self::STATUS)),
            'filters' => $request->only(['q', 'status', 'departemen', 'periode', 'dari', 'sampai']),
            'akanDatang' => Meeting::where('status', 'planned')->whereDate('scheduled_at', '>=', now()->toDateString())->count(),
            'selesai' => Meeting::where('status', 'done')->count(),
            'tanpaNotulen' => Meeting::doesntHave('minutes')->where('status', 'done')->count(),
            'total' => Meeting::count(),
        ]);
    }

    public function create()
    {
        return view('admin.meetings.create', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $data['management_period_id'] = $data['management_period_id'] ?? ManagementPeriod::current()?->getKey();
        $data['created_by'] = $request->user()->getKey();

        $meeting = Meeting::create($data);

        foreach ($this->memberIdsFrom($request) as $memberId) {
            MeetingParticipant::updateOrCreate(
                ['meeting_id' => $meeting->getKey(), 'member_id' => $memberId],
                ['status' => 'invited'],
            );
        }

        audit('create', 'Menjadwalkan rapat ' . $meeting->title, $meeting);

        if ($undang = $meeting->participants()->whereIn('status', ['invited'])->with('member.user')->get()) {
            $penerima = $undang->map(fn (MeetingParticipant $p) => $p->member?->user)->filter();
            if ($penerima->isNotEmpty()) {
                $this->notifications->push(
                    $penerima,
                    'Undangan rapat: ' . $meeting->title,
                    'Jadwal ' . ($meeting->scheduled_at?->format('d F Y H:i')) . ' di ' . ($meeting->location ?: 'lihat detail'),
                    route('admin.meetings.show', $meeting),
                    'bi-people',
                    'info',
                );
            }
        }

        return redirect()->route('admin.meetings.show', $meeting)->with('success', 'Rapat dijadwalkan.');
    }

    public function show(Request $request, Meeting $meeting)
    {
        if ($id = $request->query('lampiran')) {
            $attachment = $meeting->attachments()
                ->whereKey($id)
                ->firstOrFail();

            abort_unless(Storage::disk(self::DISK)->exists($attachment->file_path), 404, 'Berkas lampiran tidak ditemukan.');

            return Storage::disk(self::DISK)->download($attachment->file_path, $attachment->name);
        }

        $meeting->load([
            'department',
            'program',
            'period',
            'creator',
            'participants.member',
            'minutes.noteTaker',
            'attachments',
        ]);

        return view('admin.meetings.show', [
            'meeting' => $meeting,
            'members' => Member::query()->where('status', 'aktif')->orderBy('full_name')->pluck('full_name', 'id')->all(),
            'pesertaHadir' => $meeting->participants->where('status', 'attended')->count(),
        ]);
    }

    public function edit(Meeting $meeting)
    {
        $meeting->loadMissing('participants');

        return view('admin.meetings.edit', $this->formData() + [
            'meeting' => $meeting,
            'undanganAwal' => $meeting->participants->pluck('member_id')->all(),
        ]);
    }

    public function update(Request $request, Meeting $meeting)
    {
        $data = $request->validate($this->rules());

        $meeting->update($data);
        audit('update', 'Memperbarui rapat ' . $meeting->title, $meeting);

        return redirect()->route('admin.meetings.show', $meeting)->with('success', 'Data rapat diperbarui.');
    }

    public function destroy(Meeting $meeting)
    {
        $title = $meeting->title;
        $meeting->delete();
        audit('delete', 'Menghapus rapat ' . $title, $meeting);

        return redirect()->route('admin.meetings.index')->with('success', 'Rapat dipindahkan ke arsip terhapus.');
    }

    /**
     * Absensi massal: anggota yang dicentang dianggap hadir, baris peserta lama
     * yang tidak lagi dicentang dicatat tidak hadir.
     */
    public function attend(Request $request, Meeting $meeting)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(self::PARTICIPANT_STATUS)],
            'hadir' => ['nullable', 'array'],
            'hadir.*' => ['integer', Rule::exists('members', 'id')],
        ], [
            'status.required' => 'Pilih status kehadiran yang dicatat.',
        ]);

        $status = $data['status'];
        $dipilih = collect($data['hadir'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();

        if ($dipilih->isEmpty()) {
            return back()->with('error', 'Centang minimal satu anggota untuk mencatat absensi.');
        }

        $aktif = Member::query()->whereIn('id', $dipilih)->pluck('id')->all();
        $sudahAbsen = in_array($status, ['attended', 'absent'], true);

        DB::transaction(function () use ($meeting, $status, $aktif, $sudahAbsen) {
            foreach ($aktif as $memberId) {
                MeetingParticipant::updateOrCreate(
                    ['meeting_id' => $meeting->getKey(), 'member_id' => (int) $memberId],
                    [
                        'status' => $status,
                        'checked_in_at' => $status === 'attended' ? now() : null,
                    ],
                );
            }

            if ($sudahAbsen) {
                $meeting->participants()
                    ->whereNotIn('member_id', $aktif)
                    ->update(['status' => 'absent', 'checked_in_at' => null]);
            }
        });

        if ($status === 'attended' || $status === 'confirmed') {
            $meeting->update([
                'status' => in_array($meeting->status, ['planned', 'ongoing'], true) ? 'ongoing' : $meeting->status,
            ]);
        }

        audit('update', 'Mencatat absensi ' . $status . ' untuk ' . count($aktif) . ' anggota pada rapat ' . $meeting->title, $meeting);

        return back()->with('success', 'Absensi ' . count($aktif) . ' anggota tersimpan.');
    }

    /**
     * Satu rapat menyimpan satu notulen (relasi hasOne pada model Meeting).
     * Tabel meeting_minutes tidak memiliki kolom judul, jadi judul notulan
     * diambil dari judul rapat.
     */
    public function storeMinutes(Request $request, Meeting $meeting)
    {
        $data = $request->validate([
            'content' => ['required', 'string'],
            'decisions' => ['nullable', 'string'],
            'note_taker' => ['nullable', 'integer', Rule::exists('members', 'id')],
            'sahkan' => ['nullable', 'boolean'],
        ]);

        $sudahAda = $meeting->minutes()->exists();

        $minute = MeetingMinute::updateOrCreate(
            ['meeting_id' => $meeting->getKey()],
            [
                'content' => $data['content'],
                'decisions' => $data['decisions'] ?? null,
                'note_taker' => $data['note_taker'] ?? $request->user()->member?->getKey(),
                'approved_at' => $request->boolean('sahkan') ? now() : null,
            ],
        );

        audit('update', ($sudahAda ? 'Memperbarui' : 'Menyimpan') . ' notulen rapat ' . $meeting->title, $minute);

        if (! $sudahAda) {
            $this->notifications->push(
                $meeting->participants()->with('member.user')->get()->map(fn (MeetingParticipant $p) => $p->member?->user)->filter(),
                'Notulen rapat tersedia',
                $meeting->title,
                route('admin.meetings.show', $meeting),
                'bi-journal-text',
                'info',
            );
        }

        return back()->with('success', 'Notulen tersimpan.');
    }

    public function storeAttachment(Request $request, Meeting $meeting)
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'file' => ['required', ...FileStorage::validationRules('document')],
        ]);

        $file = $request->file('file');

        $attachment = $meeting->attachments()->create([
            'name' => ($data['name'] ?? null) ?: $file->getClientOriginalName(),
            'file_path' => FileStorage::store($file, 'rapat/lampiran', 'document', self::DISK),
            'mime_type' => $file->getClientMimeType(),
            'size' => (int) $file->getSize(),
            'uploaded_by' => $request->user()?->id,
        ]);

        audit('create', 'Mengunggah lampiran rapat ' . $meeting->title . ' (' . $attachment->name . ')', $attachment);

        return back()->with('success', 'Lampiran rapat diunggah.');
    }

    // ------------------------------------------------------------------ helpers

    private function formData(): array
    {
        return [
            'departmentOptions' => Department::query()->orderBy('name')->pluck('name', 'id')->all(),
            'programOptions' => Program::query()->orderBy('name')->pluck('name', 'id')->all(),
            'periodOptions' => ManagementPeriod::query()->orderByDesc('year_start')->pluck('name', 'id')->all(),
            'statusOptions' => array_combine(self::STATUS, array_map([StatusLabel::class, 'text'], self::STATUS)),
            'members' => Member::query()->where('status', 'aktif')->orderBy('full_name')->pluck('full_name', 'id')->all(),
            'activePeriodId' => ManagementPeriod::current()?->getKey(),
        ];
    }

    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'agenda' => ['nullable', 'string'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'program_id' => ['nullable', 'integer', Rule::exists('programs', 'id')],
            'management_period_id' => ['nullable', 'integer', Rule::exists('management_periods', 'id')],
            'scheduled_at' => ['required', 'date'],
            'ended_at' => ['nullable', 'date', 'after:scheduled_at'],
            'location' => ['nullable', 'string', 'max:255'],
            'online_link' => ['nullable', 'url', 'max:255'],
            'status' => ['required', Rule::in(self::STATUS)],
            'undang' => ['nullable', 'array'],
            'undang.*' => ['integer', Rule::exists('members', 'id')],
        ];
    }

    /** @return array<int, int> */
    private function memberIdsFrom(Request $request): array
    {
        return collect($request->input('undang', []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->filter(fn ($id) => Member::query()->whereKey($id)->exists())
            ->values()
            ->all();
    }

    private function applyFilters($query, Request $request): void
    {
        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%$search%")
                    ->orWhere('location', 'like', "%$search%")
                    ->orWhere('agenda', 'like', "%$search%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($departemen = $request->query('departemen')) {
            $query->where('department_id', $departemen);
        }
        if ($periode = $request->query('periode')) {
            $query->where('management_period_id', $periode);
        }
        if ($dari = $request->query('dari')) {
            $query->where('scheduled_at', '>=', Carbon::parse($dari)->startOfDay());
        }
        if ($sampai = $request->query('sampai')) {
            $query->where('scheduled_at', '<=', Carbon::parse($sampai)->endOfDay());
        }
    }
}
