<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\ManagementPeriod;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $events = Event::query()
            ->where('is_published', true)
            ->with('department')
            ->withCount('registrations')
            ->when($request->string('tab')->value() === 'selesai', fn (Builder $q) => $q->where('status', 'finished'), fn (Builder $q) => $q->whereIn('status', ['upcoming', 'ongoing']))
            ->orderBy('start_at', $request->string('tab')->value() === 'selesai' ? 'desc' : 'asc')
            ->paginate(9)
            ->withQueryString();

        return view('public.events.index', [
            'events' => $events,
            'tab' => $request->string('tab')->value() ?: 'mendatang',
            'period' => ManagementPeriod::current(),
        ]);
    }

    public function show(Event $event)
    {
        abort_unless($event->is_published, 404);

        $event->load(['department', 'program', 'registrations' => fn ($q) => $q->where('status', '!=', 'canceled')]);

        return view('public.events.show', [
            'event' => $event,
            'seatsLeft' => $this->seatsLeft($event),
            'canRegister' => $this->openForRegistration($event),
            'albums' => $event->albums()->where('is_published', true)->withCount('photos')->get(),
            'related' => Event::query()
                ->where('is_published', true)
                ->whereKeyNot($event->getKey())
                ->upcoming()
                ->take(3)
                ->get(),
        ]);
    }

    public function register(Request $request, Event $event)
    {
        abort_unless($event->is_published, 404);

        if (! $this->openForRegistration($event)) {
            return back()->with('error', 'Pendaftaran kegiatan ini sedang ditutup.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'nim' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($this->seatsLeft($event) === 0) {
            return back()->with('error', 'Kuota peserta sudah penuh.')->withInput();
        }

        $exists = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('email', $data['email'])
            ->where('status', '!=', 'canceled')
            ->exists();

        if ($exists) {
            return back()->with('error', 'Email ini sudah terdaftar pada kegiatan tersebut.')->withInput();
        }

        $registration = EventRegistration::create([
            'event_id' => $event->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'nim' => $data['nim'] ?? null,
            'notes' => $data['notes'] ?? null,
            'code' => $this->uniqueCode($event->id),
            'status' => 'pending',
        ]);

        app(NotificationService::class)->push(
            app(NotificationService::class)->usersWithPermission('events.attendance'),
            'Pendaftar baru: ' . $event->title,
            $registration->name . ' (' . $registration->email . ') mendaftar kegiatan.',
            route('admin.events.participants', $event)
        );

        return back()->with('success', 'Pendaftaran berhasil. Kode tiket: ' . $registration->code);
    }

    private function openForRegistration(Event $event): bool
    {
        return $event->registration_open
            && in_array($event->status, ['upcoming', 'ongoing'], true)
            && (! $event->registration_deadline || $event->registration_deadline->isFuture());
    }

    private function seatsLeft(Event $event): ?int
    {
        if (! $event->capacity) {
            return null;
        }

        $taken = $event->registrations()->where('status', '!=', 'canceled')->count();

        return max(0, $event->capacity - $taken);
    }

    private function uniqueCode(int $eventId): string
    {
        do {
            $code = 'HMIF-' . $eventId . '-' . Str::upper(Str::random(6));
        } while (EventRegistration::where('code', $code)->exists());

        return $code;
    }
}
