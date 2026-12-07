<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\EventRegistration;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\Program;
use App\Services\FileStorage;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EventController extends Controller
{
    private const STATUSES = [
        'upcoming' => 'Akan Datang',
        'ongoing' => 'Berlangsung',
        'finished' => 'Selesai',
        'canceled' => 'Dibatalkan',
    ];

    private const REG_STATUSES = [
        'pending' => 'Menunggu',
        'confirmed' => 'Terkonfirmasi',
        'rejected' => 'Ditolak',
        'attended' => 'Hadir',
        'canceled' => 'Batal',
    ];

    public function __construct(private QrCodeService $qr) {}

    public function index(Request $request): View
    {
        $events = Event::query()
            ->with(['department:id,name', 'program:id,name'])
            ->withCount(['registrations', 'attendances'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('department'), fn ($q) => $q->where('department_id', $request->department))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%' . $request->q . '%'))
            ->orderByDesc('start_at')
            ->paginate(12)
            ->withQueryString();

        return view('admin.events.index', [
            'events' => $events,
            'statuses' => self::STATUSES,
            'departments' => Department::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('admin.events.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateEvent($request);
        $data['management_period_id'] = ManagementPeriod::current()?->id;
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['created_by'] = $request->user()->id;
        $data['qr_secret'] = $request->filled('qr_secret') ? $request->qr_secret : bin2hex(random_bytes(20));

        if ($request->hasFile('cover')) {
            $data['cover'] = FileStorage::store($request->file('cover'), 'events', 'image', 'public');
        }

        $event = Event::create($data);
        audit('create', "Membuat kegiatan {$event->title}", $event);

        return redirect()->route('admin.events.show', $event)->with('success', 'Kegiatan berhasil dibuat.');
    }

    public function show(Event $event): View
    {
        $event->load(['program:id,name', 'department:id,name', 'tasks:id,event_id,title,column', 'albums:id,event_id,title']);
        $event->loadCount(['registrations', 'attendances']);

        return view('admin.events.show', [
            'event' => $event,
            'regStatuses' => self::REG_STATUSES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function edit(Event $event): View
    {
        return view('admin.events.edit', ['event' => $event] + $this->formData());
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $data = $this->validateEvent($request);

        if ($request->filled('title') && $request->title !== $event->title) {
            $data['slug'] = $this->uniqueSlug($request->title, $event->id);
        }

        if ($request->hasFile('cover')) {
            if ($event->cover) {
                FileStorage::delete($event->cover, 'public');
            }
            $data['cover'] = FileStorage::store($request->file('cover'), 'events', 'image', 'public');
        }

        // qr_secret dipertahankan bila tidak diisi ulang.
        if (empty($data['qr_secret'])) {
            unset($data['qr_secret']);
        }

        $event->update($data);
        audit('update', "Mengubah kegiatan {$event->title}", $event);

        return redirect()->route('admin.events.show', $event)->with('success', 'Kegiatan berhasil diperbarui.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $title = $event->title;
        $event->delete();
        audit('delete', "Menghapus kegiatan {$title}", $event);

        return redirect()->route('admin.events.index')->with('success', 'Kegiatan dihapus.');
    }

    // ---------------- Peserta ----------------

    public function participants(Request $request, Event $event): View
    {
        $registrations = $event->registrations()
            ->with('member:id,full_name,nim')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where(function ($sub) use ($request) {
                $term = '%' . $request->q . '%';
                $sub->where('name', 'like', $term)->orWhere('code', 'like', $term)->orWhere('email', 'like', $term);
            }))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.events.participants', [
            'event' => $event,
            'registrations' => $registrations,
            'regStatuses' => self::REG_STATUSES,
            'isFull' => $event->capacity && $event->registrations()->whereIn('status', ['pending', 'confirmed', 'attended'])->count() >= $event->capacity,
        ]);
    }

    public function updateRegistration(Request $request, Event $event, EventRegistration $registration): RedirectResponse
    {
        abort_unless($registration->event_id === $event->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,confirmed,rejected,attended,canceled'],
        ]);

        $registration->update(['status' => $validated['status']]);
        audit('update', "Ubah status peserta {$registration->name} jadi {$validated['status']} pada {$event->title}", $registration);

        return back()->with('success', 'Status peserta diperbarui.');
    }

    // ---------------- Absensi ----------------

    public function attendance(Request $request, Event $event): View
    {
        $registrations = $event->registrations()
            ->with('attendances')
            ->orderBy('name')
            ->get();

        $attendances = $event->attendances()
            ->with(['registration:id,name,code', 'member:id,full_name'])
            ->latest('checked_in_at')
            ->get();

        return view('admin.events.attendance', [
            'event' => $event,
            'registrations' => $registrations,
            'attendances' => $attendances,
            'members' => Member::where('status', 'aktif')->orderBy('full_name')->get(['id', 'full_name', 'nim']),
        ]);
    }

    public function scanQr(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'payload' => ['required', 'string'],
        ]);

        $verified = $this->qr->verify(trim($validated['payload']), (string) $event->qr_secret);

        if (! $verified) {
            return back()->with('error', 'QR tidak valid untuk kegiatan ini.');
        }

        if ($verified['event_id'] !== $event->id) {
            return back()->with('error', 'QR berasal dari kegiatan lain dan ditolak.');
        }

        $registration = $event->registrations()->where('code', $verified['code'])->first();
        if (! $registration) {
            return back()->with('error', 'Peserta dengan kode tersebut tidak terdaftar pada kegiatan ini.');
        }

        if ($event->attendances()->where('event_registration_id', $registration->id)->exists()) {
            return back()->with('error', "Peserta {$registration->name} sudah absen (duplikat ditolak).");
        }

        $this->recordAttendance($event, [
            'event_registration_id' => $registration->id,
            'member_id' => $registration->member_id,
        ], 'qr');

        $registration->update(['status' => 'attended']);

        return back()->with('success', "Kehadiran {$registration->name} tercatat via QR.");
    }

    public function manualAttendance(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'event_registration_id' => ['nullable', 'exists:event_registrations,id'],
            'member_id' => ['nullable', 'exists:members,id'],
        ]);

        if (empty($validated['event_registration_id']) && empty($validated['member_id'])) {
            return back()->with('error', 'Pilih peserta atau pengurus yang hadir.');
        }

        if (! empty($validated['event_registration_id'])) {
            $registration = EventRegistration::findOrFail($validated['event_registration_id']);
            abort_unless($registration->event_id === $event->id, 404);

            if ($event->attendances()->where('event_registration_id', $registration->id)->exists()) {
                return back()->with('error', 'Peserta sudah tercatat hadir.');
            }

            $this->recordAttendance($event, [
                'event_registration_id' => $registration->id,
                'member_id' => $registration->member_id,
            ], 'manual');
            $registration->update(['status' => 'attended']);

            return back()->with('success', "Kehadiran {$registration->name} dicatat manual.");
        }

        // Pengurus / anggota tanpa registrasi peserta.
        if ($event->attendances()->where('member_id', $validated['member_id'])->whereNull('event_registration_id')->exists()) {
            return back()->with('error', 'Pengurus sudah tercatat hadir.');
        }

        $member = Member::findOrFail($validated['member_id']);
        $this->recordAttendance($event, ['member_id' => $member->id], 'manual');

        return back()->with('success', "Kehadiran {$member->full_name} dicatat manual.");
    }

    public function qrPoster(Event $event): View
    {
        abort_if(! $event->qr_secret, 'error', 'Kegiatan belum memiliki rahasia QR. Simpan kegiatan terlebih dahulu.');

        $registrations = $event->registrations()
            ->whereIn('status', ['pending', 'confirmed', 'attended'])
            ->orderBy('name')
            ->get()
            ->map(function (EventRegistration $reg) use ($event) {
                $reg->qr_svg = $this->qr->svg($this->qr->payload($event->id, $reg->code, $event->qr_secret), 160);

                return $reg;
            });

        $eventQr = $this->qr->svg($this->qr->payload($event->id, $event->slug, (string) $event->qr_secret), 220);

        return view('admin.events.qr-poster', compact('event', 'registrations', 'eventQr'));
    }

    public function rekap(Event $event): View
    {
        $registrations = $event->registrations()->with('attendances')->orderBy('name')->get();

        $summary = [
            'total_pendaftar' => $registrations->count(),
            'terkonfirmasi' => $registrations->where('status', 'confirmed')->count(),
            'hadir' => $event->attendances()->count(),
            'tidak_hadir' => max(0, $registrations->whereIn('status', ['confirmed', 'attended'])->count() - $event->attendances()->count()),
        ];

        return view('admin.events.rekap', [
            'event' => $event,
            'registrations' => $registrations,
            'summary' => $summary,
            'attendances' => $event->attendances()->with(['registration', 'member'])->latest('checked_in_at')->get(),
        ]);
    }

    // ---------------- Helper ----------------

    private function recordAttendance(Event $event, array $data, string $method): EventAttendance
    {
        return EventAttendance::create([
            'event_id' => $event->id,
            'event_registration_id' => $data['event_registration_id'] ?? null,
            'member_id' => $data['member_id'] ?? null,
            'method' => $method,
            'checked_in_by' => auth()->id(),
            'checked_in_at' => now(),
        ]);
    }

    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', 'in:upcoming,ongoing,finished,canceled'],
            'registration_open' => ['boolean'],
            'registration_deadline' => ['nullable', 'date'],
            'qr_secret' => ['nullable', 'string', 'max:64'],
            'is_published' => ['boolean'],
            'cover' => ['nullable', ...FileStorage::validationRules('image')],
        ]);
    }

    private function formData(): array
    {
        return [
            'programs' => Program::orderBy('name')->get(['id', 'name']),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'statuses' => self::STATUSES,
            'regStatuses' => self::REG_STATUSES,
        ];
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $i = 1;
        while (Event::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . ++$i;
        }

        return $slug;
    }
}
