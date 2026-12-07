<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\EventRegistration;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\MemberDue;
use App\Models\Position;
use App\Models\PositionAssignment;
use App\Models\Task;
use App\Models\User;
use App\Support\AudienceResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Member self-service area. Every query is keyed on the member record linked to the
 * logged-in account, so there is no route parameter that could address another member.
 */
class MemberHomeController extends Controller
{
    public function index(Request $request): View
    {
        $member = $this->member($request);
        $userId = $request->user()->getKey();

        $tasks = Task::query()
            ->where('assigned_to', $member->getKey())
            ->with(['program:id,name', 'event:id,title'])
            ->get();

        $registrations = EventRegistration::query()
            ->where('member_id', $member->getKey())
            ->with('event:id,title,slug,start_at,status,location')
            ->whereHas('event', fn ($q) => $q->where('start_at', '>=', now()->subDay())->where('status', '!=', 'canceled'))
            ->latest()
            ->limit(5)
            ->get();

        $dues = MemberDue::query()->where('member_id', $member->getKey())->orderByDesc('due_for')->get();

        $announcements = $this->announcementQuery($request->user())
            ->with(['reads' => fn ($q) => $q->where('user_id', $userId)])
            ->limit(5)
            ->get();

        return view('member.home.dashboard', [
            'member' => $member,
            'period' => ManagementPeriod::current(),
            'assignments' => $this->assignments($member),
            'taskCounts' => [
                'todo' => $tasks->where('column', 'todo')->count(),
                'in_progress' => $tasks->where('column', 'in_progress')->count(),
                'review' => $tasks->where('column', 'review')->count(),
                'done' => $tasks->where('column', 'done')->count(),
            ],
            'taskTotal' => $tasks->count(),
            'taskOverdue' => $tasks->where('column', '!=', 'done')
                ->filter(fn (Task $t) => $t->due_date && Carbon::parse($t->due_date)->isBefore(today()))
                ->count(),
            'nextTasks' => $tasks->sortBy(fn (Task $t) => $t->due_date ? Carbon::parse($t->due_date)->timestamp : PHP_INT_MAX)
                ->take(4)
                ->values(),
            'registrations' => $registrations,
            'dues' => $dues->take(6),
            'dueOpen' => $dues->where('status', '!=', 'paid')->count(),
            'dueOutstanding' => (float) $dues->sum(fn (MemberDue $d) => max(0, (float) $d->amount - (float) $d->paid_amount)),
            'announcements' => $announcements,
            'announcementUnread' => $announcements->reject(fn (Announcement $a) => $a->reads->isNotEmpty())->count(),
        ]);
    }

    /** Struktur organisasi periode aktif + posisi anggota ini di dalamnya. */
    public function organization(Request $request): View
    {
        $member = $this->member($request);
        $period = ManagementPeriod::current();

        $positions = Position::query()
            ->with([
                'department:id,name',
                'division:id,name',
                'assignments' => fn ($q) => $q
                    ->with('member:id,full_name,photo')
                    ->where(fn ($w) => $w->whereNull('ended_at')->orWhere('ended_at', '>', now())),
            ])
            ->where('is_published', true)
            ->when($period, fn ($q) => $q->where('management_period_id', $period->getKey()))
            ->orderByRaw("field(tier,'ketua','wakil_ketua','sekretaris','bendahara','kepala_departemen','kepala_divisi','pengurus','anggota')")
            ->orderBy('sort_order')
            ->get();

        return view('member.home.organization', [
            'member' => $member,
            'period' => $period,
            'positions' => $positions,
            'myPositions' => $this->assignments($member),
            'tiers' => $positions->groupBy('tier'),
        ]);
    }

    public function announcements(Request $request): View
    {
        $user = $request->user();

        $announcements = $this->announcementQuery($user)
            ->with(['reads' => fn ($q) => $q->where('user_id', $user->getKey()), 'reader:id,name'])
            ->paginate(10);

        return view('member.home.announcements', [
            'member' => $this->member($request),
            'context' => AudienceResolver::contextFor($user),
            'announcements' => $announcements,
            'unreadOnPage' => $announcements->getCollection()
                ->reject(fn (Announcement $a) => $a->reads->isNotEmpty())
                ->count(),
        ]);
    }

    /** Idempotent: re-marking an already read announcement changes nothing. */
    public function markRead(Request $request, Announcement $announcement): RedirectResponse
    {
        $user = $request->user();

        abort_unless(AudienceResolver::accepts($announcement, $user), 403, 'Pengumuman ini bukan ditujukan untuk Anda.');

        $alreadyRead = AnnouncementRead::query()
            ->where('announcement_id', $announcement->getKey())
            ->where('user_id', $user->getKey())
            ->exists();

        if (! $alreadyRead) {
            $announcement->reads()->create(['user_id' => $user->getKey(), 'read_at' => now()]);
        }

        return back()->with('success', $alreadyRead ? 'Sudah ditandai dibaca.' : 'Pengumuman ditandai sudah dibaca.');
    }

    // ------------------------------------------------------------------ helpers

    /**
     * The member row owned by the logged-in account. 403 when the account is not
     * linked to a member, because every query below is keyed on that id.
     */
    protected function member(Request $request): Member
    {
        $member = $request->user()->member;

        abort_if(! $member, 403, 'Akun Anda belum tertaut dengan data anggota HMIF. Hubungi Sekretaris.');

        return $member;
    }

    /** Announcements published, not expired, and addressed to this account. */
    private function announcementQuery(User $user): Builder
    {
        $query = Announcement::query()
            ->where('published_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));

        return AudienceResolver::visibleTo($query, $user)->latest('published_at');
    }

    /** @return Collection<int, PositionAssignment> */
    private function assignments(Member $member): Collection
    {
        $period = ManagementPeriod::current();

        return PositionAssignment::query()
            ->with(['position:id,name,tier,department_id,division_id', 'position.department:id,name', 'position.division:id,name'])
            ->where('member_id', $member->getKey())
            ->when($period, fn ($q) => $q->where('management_period_id', $period->getKey()))
            ->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>', now()))
            ->get();
    }
}
