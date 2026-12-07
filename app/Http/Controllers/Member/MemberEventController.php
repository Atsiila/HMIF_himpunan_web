<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Kegiatan that are open for registration, self-service for the logged-in member.
 */
class MemberEventController extends Controller
{
    public function index(Request $request): View
    {
        $member = $this->member($request);

        $events = Event::query()
            ->with('department:id,name')
            ->where('registration_open', true)
            ->where('is_published', true)
            ->where('status', '!=', 'canceled')
            ->when($request->query('filter') === 'upcoming', fn ($q) => $q->where('start_at', '>=', now()))
            ->orderBy('start_at')
            ->paginate(9)
            ->withQueryString();

        $mine = EventRegistration::query()
            ->where('member_id', $member->getKey())
            ->whereIn('event_id', $events->pluck('id'))
            ->get()
            ->keyBy('event_id');

        $filled = DB::table('event_registrations')
            ->whereIn('event_id', $events->pluck('id'))
            ->whereIn('status', ['pending', 'confirmed', 'attended'])
            ->groupBy('event_id')
            ->selectRaw('event_id, count(*) as total')
            ->pluck('total', 'event_id');

        return view('member.events.index', [
            'events' => $events,
            'mine' => $mine,
            'filled' => $filled,
        ]);
    }

    public function show(Request $request, Event $event): View
    {
        $member = $this->member($request);

        abort_unless($event->is_published, 404);

        $registration = EventRegistration::query()
            ->where('event_id', $event->getKey())
            ->where('member_id', $member->getKey())
            ->first();

        $taken = EventRegistration::query()
            ->where('event_id', $event->getKey())
            ->whereIn('status', ['pending', 'confirmed', 'attended'])
            ->count();

        return view('member.events.show', [
            'event' => $event,
            'member' => $member,
            'registration' => $registration,
            'taken' => $taken,
            'seatsLeft' => $event->capacity === null ? null : max(0, (int) $event->capacity - $taken),
            'canRegister' => $this->registrationOpen($event, $taken),
        ]);
    }

    public function register(Request $request, Event $event): RedirectResponse
    {
        $member = $this->member($request);

        abort_unless($event->is_published, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $taken = EventRegistration::query()
            ->where('event_id', $event->getKey())
            ->whereIn('status', ['pending', 'confirmed', 'attended'])
            ->count();

        if (! $this->registrationOpen($event, $taken)) {
            throw ValidationException::withMessages([
                'name' => ! $event->registration_open
                    ? 'Pendaftaran kegiatan ini sedang ditutup.'
                    : 'Pendaftaran kegiatan ini sudah ditutup (kuota penuh atau melewati batas waktu).',
            ]);
        }

        $duplicate = EventRegistration::query()
            ->where('event_id', $event->getKey())
            ->where(fn ($q) => $q->where('member_id', $member->getKey())->orWhereRaw('lower(email) = ?', [strtolower($validated['email'])]))
            ->where('status', '!=', 'canceled')
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages(['email' => 'Anda sudah terdaftar pada kegiatan ini.']);
        }

        $registration = EventRegistration::create([
            'event_id' => $event->getKey(),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => ($validated['phone'] ?? null) ?: $member->phone,
            'nim' => $member->nim,
            'member_id' => $member->getKey(),
            'code' => $this->uniqueCode((int) $event->getKey()),
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        audit('create', 'Mendaftarkan diri pada kegiatan: ' . $event->title, $registration);

        return back()->with('success', 'Pendaftaran berhasil. Kode peserta: ' . $registration->code);
    }

    /** Withdraw while the day of the event has not arrived yet. */
    public function cancelRegistration(Request $request, Event $event): RedirectResponse
    {
        $member = $this->member($request);

        $registration = EventRegistration::query()
            ->where('event_id', $event->getKey())
            ->where('member_id', $member->getKey())
            ->first();

        abort_if(! $registration, 404, 'Anda tidak memiliki pendaftaran pada kegiatan ini.');

        if (in_array($registration->status, ['attended', 'canceled'], true)) {
            return back()->with('error', 'Pendaftaran yang sudah hadir atau dibatalkan tidak dapat diubah.');
        }

        if ($event->start_at && $event->start_at->startOfDay()->lessThanOrEqualTo(today())) {
            return back()->with('error', 'Pembatalan tidak lagi tersedia karena kegiatan sudah pada hari-H atau sudah berlalu.');
        }

        $registration->update(['status' => 'canceled']);

        audit('update', 'Membatalkan pendaftaran kegiatan: ' . $event->title, $registration);

        return back()->with('success', 'Pendaftaran kegiatan dibatalkan.');
    }

    // ------------------------------------------------------------------ helpers

    private function member(Request $request): Member
    {
        $member = $request->user()->member;

        abort_if(! $member, 403, 'Akun Anda belum tertaut dengan data anggota HMIF. Hubungi Sekretaris.');

        return $member;
    }

    private function registrationOpen(Event $event, int $taken): bool
    {
        if (! $event->registration_open || ! $event->is_published || $event->status === 'canceled') {
            return false;
        }

        if ($event->start_at && $event->start_at->lessThan(now())) {
            return false;
        }

        if ($event->registration_deadline && $event->registration_deadline->lessThan(now())) {
            return false;
        }

        return $event->capacity === null || $taken < (int) $event->capacity;
    }

    private function uniqueCode(int $eventId): string
    {
        do {
            $code = strtoupper($eventId . '-' . Str::random(6));
        } while (EventRegistration::where('code', $code)->exists());

        return $code;
    }
}
