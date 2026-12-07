<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\ManagementPeriod;
use App\Models\Position;
use App\Models\PositionTier;
use Illuminate\Support\Collection;

class OrganizationController extends Controller
{
    public function structure()
    {
        $period = ManagementPeriod::current();

        return view('public.structure', [
            'period' => $period,
            'chart' => $period ? $this->chart($period) : null,
        ]);
    }

    public function archive()
    {
        abort_unless((string) setting('public_show_period_archive', '1') !== '0', 404);

        $active = ManagementPeriod::current();

        $periods = ManagementPeriod::query()
            ->where('show_in_archive', true)
            ->when($active, fn ($q, $a) => $q->whereKeyNot($a->getKey()), fn ($q) => $q->where('status', '!=', 'active'))
            ->orderByDesc('year_start')
            ->get()
            ->map(fn (ManagementPeriod $p) => ['period' => $p, 'chart' => $this->chart($p)]);

        return view('public.archive', ['periods' => $periods]);
    }

    /**
     * Susunan struktur dari database: formasi inti, lalu departemen beserta
     * kepala, divisi, dan pengurusnya. Tidak ada nama yang ditulis manual di Blade.
     */
    private function chart(ManagementPeriod $period): array
    {
        $topTiers = PositionTier::coreSlugs() ?: ['ketua', 'wakil_ketua', 'sekretaris', 'bendahara'];

        $positions = Position::query()
            ->where('is_published', true)
            ->where('management_period_id', $period->id)
            ->with(['assignments.member', 'department', 'division'])
            ->orderBy('sort_order')
            ->get();

        $core = $positions
            ->filter(fn (Position $p) => in_array($p->tier, $topTiers, true) || ($p->department_id === null && $p->division_id === null))
            ->sortBy(fn (Position $p) => [
                in_array($p->tier, $topTiers, true) ? array_search($p->tier, $topTiers, true) : 999,
                $p->sort_order,
            ])
            ->map(fn (Position $p) => $this->node($p))
            ->values();

        $departments = Department::query()
            ->where('management_period_id', $period->id)
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->with(['divisions' => fn ($q) => $q->orderBy('sort_order')])
            ->get()
            ->map(function (Department $department) use ($positions, $topTiers) {
                $head = $positions->first(fn (Position $p) => $p->tier === 'kepala_departemen' && $p->department_id === $department->id);

                return [
                    'department' => $department,
                    'head' => $head ? $this->node($head) : null,
                    'divisions' => $department->divisions->map(function ($division) use ($positions, $topTiers) {
                        $head = $positions->first(fn (Position $p) => $p->tier === 'kepala_divisi' && $p->division_id === $division->id);

                        $staff = $positions
                            ->filter(fn (Position $p) => $p->division_id === $division->id && ! in_array($p->tier, array_merge($topTiers, ['kepala_departemen', 'kepala_divisi']), true))
                            ->flatMap(fn (Position $p) => $this->nodes($p))
                            ->values();

                        return ['division' => $division, 'head' => $head ? $this->node($head) : null, 'staff' => $staff];
                    }),
                    'direct' => $positions
                        ->filter(fn (Position $p) => $p->division_id === null && $p->department_id === $department->id && $p->tier !== 'kepala_departemen')
                        ->flatMap(fn (Position $p) => $this->nodes($p))
                        ->values(),
                ];
            });

        return ['core' => $core, 'departments' => $departments];
    }

    /** @return array{position: Position, holder: \App\Models\Member|null} */
    private function node(Position $position): array
    {
        return [
            'position' => $position,
            'holder' => $this->holder($position->assignments),
        ];
    }

    /**
     * Untuk jabatan yang bisa dipegang banyak orang sekaligus (seperti Anggota Divisi / Pengurus),
     * tampilkan seluruh pemegang aktif sebagai node masing-masing pada struktur organisasi.
     *
     * @return Collection<int, array{position: Position, holder: \App\Models\Member|null}>
     */
    private function nodes(Position $position): Collection
    {
        $holders = $this->holders($position->assignments);

        if ($holders->isEmpty()) {
            return collect([['position' => $position, 'holder' => null]]);
        }

        return $holders->map(fn ($member) => [
            'position' => $position,
            'holder' => $member,
        ]);
    }

    private function holder(Collection $assignments): ?\App\Models\Member
    {
        return $this->holders($assignments)->first();
    }

    /** @return Collection<int, \App\Models\Member> */
    private function holders(Collection $assignments): Collection
    {
        $active = $assignments
            ->filter(fn ($a) => $a->member !== null && ($a->ended_at === null || $a->ended_at->gte(now()->toDateString())))
            ->pluck('member')
            ->unique('id')
            ->values();

        if ($active->isNotEmpty()) {
            return $active;
        }

        return $assignments->pluck('member')->filter()->unique('id')->values();
    }
}
