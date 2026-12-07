<?php

namespace App\Support;

use App\Models\Announcement;
use App\Models\Division;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\Position;
use App\Models\PositionAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Single place that answers: "who is supposed to see / receive this internal
 * announcement?" Both the admin form (pushing notifications) and the member
 * area (listing announcements) go through here so the two can never disagree.
 *
 * Audience semantics on `announcements.audience`:
 *  - all         -> every active account
 *  - pengurus    -> member that still holds a position in the active period (any tier except 'anggota')
 *  - anggota     -> every account that is linked to a member record
 *  - departemen  -> member holding a position in that department (directly or through one of its divisions)
 *  - divisi      -> member holding a position in that division
 *  - angkatan    -> member with the matching `members.batch`
 */
class AudienceResolver
{
    /** @var array<int, array<string, mixed>> per-user context cache for one request */
    private static array $context = [];

    /**
     * Accounts that must receive the announcement.
     *
     * @return Collection<int, User>
     */
    public static function usersFor(Announcement $announcement): Collection
    {
        $query = User::query()->where('is_active', true);

        $memberIds = match ($announcement->audience) {
            'pengurus' => self::pengurusMemberIds(),
            'departemen' => $announcement->department_id ? self::departmentMemberIds((int) $announcement->department_id) : [],
            'divisi' => $announcement->division_id ? self::divisionMemberIds((int) $announcement->division_id) : [],
            default => null,
        };

        if ($memberIds !== null) {
            if ($memberIds === []) {
                return collect();
            }

            return $query->whereHas('member', fn (Builder $q) => $q->whereIn('members.id', $memberIds))->get();
        }

        if ($announcement->audience === 'angkatan') {
            $batch = trim((string) $announcement->batch);

            if ($batch === '') {
                return collect();
            }

            return $query->whereHas('member', fn (Builder $q) => $q->where('batch', $batch))->get();
        }

        if ($announcement->audience === 'anggota') {
            return $query->whereHas('member')->get();
        }

        return $query->get();
    }

    /**
     * Announcements addressed to this account (also used to authorise markRead).
     * Only published rows are returned; expiry is honoured.
     */
    public static function visibleTo(Builder $query, User $user): Builder
    {
        $ctx = self::contextFor($user);

        return $query
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->where(function (Builder $o) use ($ctx): void {
                $o->where('audience', 'all');

                if ($ctx['member_id'] !== null) {
                    $o->orWhere('audience', 'anggota');
                }

                if ($ctx['is_pengurus']) {
                    $o->orWhere('audience', 'pengurus');
                }

                foreach ($ctx['department_ids'] as $departmentId) {
                    $o->orWhere(fn (Builder $d) => $d->where('audience', 'departemen')->where('department_id', $departmentId));
                }

                foreach ($ctx['division_ids'] as $divisionId) {
                    $o->orWhere(fn (Builder $d) => $d->where('audience', 'divisi')->where('division_id', $divisionId));
                }

                if ($ctx['batch'] !== null) {
                    $o->orWhere(fn (Builder $b) => $b->where('audience', 'angkatan')->where('batch', $ctx['batch']));
                }
            });
    }

    /**
     * Is this announcement addressed to this account?
     */
    public static function accepts(Announcement $announcement, User $user): bool
    {
        return self::visibleTo(Announcement::query()->whereKey($announcement->getKey()), $user)->exists();
    }

    /**
     * Everything the member area needs to know about "who am I" in one pass.
     *
     * @return array{member_id: int|null, batch: string|null, department_ids: array<int,int>, division_ids: array<int,int>, is_pengurus: bool}
     */
    public static function contextFor(User $user): array
    {
        if (isset(self::$context[$user->getKey()])) {
            return self::$context[$user->getKey()];
        }

        $member = $user->member;

        if (! $member) {
            return self::$context[$user->getKey()] = [
                'member_id' => null,
                'batch' => null,
                'department_ids' => [],
                'division_ids' => [],
                'is_pengurus' => false,
            ];
        }

        $positions = Position::query()
            ->whereIn('id', self::assignedPositionIds($member))
            ->get(['id', 'tier', 'department_id', 'division_id']);

        $departmentIds = $positions->pluck('department_id')->filter()->map(fn ($v) => (int) $v)->unique()->values()->all();
        $divisionIds = $positions->pluck('division_id')->filter()->map(fn ($v) => (int) $v)->unique()->values()->all();

        // A division seat also belongs to its department, so department
        // announcements reach division staff too.
        if ($divisionIds !== []) {
            $extra = Division::query()->whereIn('id', $divisionIds)->pluck('department_id')->filter()->map(fn ($v) => (int) $v)->all();
            $departmentIds = array_values(array_unique([...$departmentIds, ...$extra]));
        }

        return self::$context[$user->getKey()] = [
            'member_id' => (int) $member->getKey(),
            'batch' => $member->batch ? (string) $member->batch : null,
            'department_ids' => $departmentIds,
            'division_ids' => $divisionIds,
            'is_pengurus' => $positions->contains(fn (Position $p) => $p->tier !== 'anggota'),
        ];
    }

    /** @return array<int, int> */
    private static function assignedPositionIds(Member $member): array
    {
        $periodId = self::periodId();

        return PositionAssignment::query()
            ->where('member_id', $member->getKey())
            ->where(function (Builder $q) use ($periodId): void {
                if ($periodId) {
                    $q->where('management_period_id', $periodId);
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->where(function (Builder $q): void {
                $q->whereNull('ended_at')->orWhere('ended_at', '>', now());
            })
            ->pluck('position_id')
            ->filter()
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values()
            ->all();
    }

    /** @return array<int, int> */
    private static function pengurusMemberIds(): array
    {
        $periodId = self::periodId();

        if (! $periodId) {
            return [];
        }

        return Position::query()
            ->where('management_period_id', $periodId)
            ->where('tier', '!=', 'anggota')
            ->pluck('id')
            ->pipe(fn ($positionIds) => PositionAssignment::query()
                ->whereIn('position_id', $positionIds)
                ->where('management_period_id', $periodId)
                ->where(function (Builder $q): void {
                    $q->whereNull('ended_at')->orWhere('ended_at', '>', now());
                })
                ->pluck('member_id')
                ->filter()
                ->map(fn ($v) => (int) $v)
                ->unique()
                ->values()
                ->all());
    }

    /** @return array<int, int> */
    private static function departmentMemberIds(int $departmentId): array
    {
        $divisionIds = Division::query()->where('department_id', $departmentId)->pluck('id');

        $positionIds = Position::query()
            ->where(function (Builder $q) use ($departmentId, $divisionIds): void {
                $q->where('department_id', $departmentId)->orWhereIn('division_id', $divisionIds);
            })
            ->pluck('id');

        return self::assignees($positionIds);
    }

    /** @return array<int, int> */
    private static function divisionMemberIds(int $divisionId): array
    {
        return self::assignees(Position::query()->where('division_id', $divisionId)->pluck('id'));
    }

    /**
     * @param  Collection<int, int>  $positionIds
     * @return array<int, int>
     */
    private static function assignees(Collection $positionIds): array
    {
        if ($positionIds->isEmpty()) {
            return [];
        }

        return PositionAssignment::query()
            ->whereIn('position_id', $positionIds)
            ->where(function (Builder $q): void {
                $q->whereNull('ended_at')->orWhere('ended_at', '>', now());
            })
            ->pluck('member_id')
            ->filter()
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values()
            ->all();
    }

    private static function periodId(): ?int
    {
        return ManagementPeriod::current()?->getKey();
    }
}
