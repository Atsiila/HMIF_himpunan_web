<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\Member;
use App\Support\AudienceResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Rapat yang menarget anggota ini: lewat daftar peserta (meeting_participants)
 * atau lewat departemen tempat ia duduk (meeting.department_id).
 */
class MemberMeetingController extends Controller
{
    public function index(Request $request): View
    {
        $member = $this->member($request);
        $context = AudienceResolver::contextFor($request->user());

        $invitedIds = MeetingParticipant::query()->where('member_id', $member->getKey())->pluck('meeting_id');

        $meetings = Meeting::query()
            ->with(['department:id,name', 'participants' => fn ($q) => $q->where('member_id', $member->getKey())])
            ->where(fn ($q) => $q
                ->whereIn('id', $invitedIds)
                ->orWhereIn('department_id', $context['department_ids'] ?: [0]))
            ->where('scheduled_at', '>=', now()->subDays(30))
            ->orderBy('scheduled_at')
            ->get()
            ->map(function (Meeting $meeting): array {
                $row = $meeting->participants->first();

                return [
                    'meeting' => $meeting,
                    'participant' => $row,
                    'status' => $row?->status ?? 'invited',
                    'can_confirm' => $this->confirmable($meeting, $row),
                    'reason' => $this->blockedReason($meeting, $row),
                ];
            })
            ->sortByDesc(fn (array $item) => $item['meeting']->status === 'planned' ? 1 : 0)
            ->values();

        return view('member.meetings.index', [
            'meetings' => $meetings,
            'confirmedCount' => $meetings->where('status', 'confirmed')->count(),
            'upcomingCount' => $meetings->filter(fn (array $item) => $item['meeting']->status === 'planned')->count(),
        ]);
    }

    /** Konfirmasi kehadiran; menulis ke meeting_participants.status = confirmed. */
    public function confirm(Request $request, Meeting $meeting): RedirectResponse
    {
        $member = $this->member($request);

        $participant = MeetingParticipant::query()
            ->where('meeting_id', $meeting->getKey())
            ->where('member_id', $member->getKey())
            ->first();

        // Only members who were actually invited (row exists) or who sit in the
        // department the meeting belongs to may respond.
        $context = AudienceResolver::contextFor($request->user());
        $targetedByDepartment = $meeting->department_id && in_array((int) $meeting->department_id, $context['department_ids'], true);

        abort_unless($participant || $targetedByDepartment, 403, 'Anda tidak diundang pada rapat ini.');

        if (! $this->confirmable($meeting, $participant)) {
            return back()->with('error', $this->blockedReason($meeting, $participant) ?? 'Konfirmasi tidak tersedia untuk rapat ini.');
        }

        if ($participant) {
            $participant->update(['status' => 'confirmed']);
        } else {
            $participant = MeetingParticipant::create([
                'meeting_id' => $meeting->getKey(),
                'member_id' => $member->getKey(),
                'status' => 'confirmed',
            ]);
        }

        audit('update', 'Konfirmasi kehadiran rapat: ' . $meeting->title, $participant);

        return back()->with('success', 'Kehadiran Anda pada rapat ini terkonfirmasi.');
    }

    // ------------------------------------------------------------------ helpers

    private function member(Request $request): Member
    {
        $member = $request->user()->member;

        abort_if(! $member, 403, 'Akun Anda belum tertaut dengan data anggota HMIF. Hubungi Sekretaris.');

        return $member;
    }

    private function confirmable(Meeting $meeting, ?MeetingParticipant $row): bool
    {
        if ($meeting->status === 'canceled') {
            return false;
        }

        if ($meeting->scheduled_at && $meeting->scheduled_at->lessThan(now())) {
            return false;
        }

        return ! in_array($row?->status, ['attended', 'absent'], true);
    }

    private function blockedReason(Meeting $meeting, ?MeetingParticipant $row): ?string
    {
        if ($meeting->status === 'canceled') {
            return 'Rapat ini dibatalkan.';
        }

        if ($row?->status === 'attended') {
            return 'Anda sudah tercatat hadir pada rapat ini.';
        }

        if ($meeting->scheduled_at && $meeting->scheduled_at->lessThan(now())) {
            return 'Rapat sudah berlangsung, konfirmasi tidak dapat lagi diubah (per ' . Carbon::parse($meeting->scheduled_at)->format('d/m/Y H:i') . ').';
        }

        return null;
    }
}
