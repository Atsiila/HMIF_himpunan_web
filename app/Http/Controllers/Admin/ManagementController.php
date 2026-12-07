<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Division;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\Position;
use App\Models\PositionAssignment;
use App\Models\PositionTier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class ManagementController extends Controller
{
    private const TIERS = [
        'ketua' => 'Ketua Umum',
        'wakil_ketua' => 'Wakil Ketua',
        'sekretaris' => 'Sekretaris',
        'bendahara' => 'Bendahara',
        'kepala_departemen' => 'Kepala Divisi',
        'kepala_divisi' => 'Koordinator Sub-Divisi',
        'pengurus' => 'Pengurus',
        'anggota' => 'Anggota',
    ];

    /** Jabatan inti yang selalu satu pemegang. */
    private const SINGLEHOLDER_TIERS = ['ketua', 'wakil_ketua', 'sekretaris', 'bendahara', 'kepala_departemen', 'kepala_divisi'];

    // ------------------------------------------------------------------ board

    public function index(Request $request): View
    {
        $period = ManagementPeriod::current();

        if ($period === null) {
            return view('admin.management.index', [
                'period' => null,
                'core' => collect(),
                'positions' => collect(),
                'departments' => collect(),
                'byPosition' => collect(),
                'historyByPosition' => collect(),
                'departmentPositions' => collect(),
                'positionOptions' => [],
                'divisionsByDepartment' => collect(),
                'memberOptions' => [],
                'tiers' => $this->tierOptions(),
                'tierRows' => $this->tierRows(),
            ]);
        }

        $departments = Department::query()
            ->withCount(['divisions', 'positions'])
            ->with(['divisions.positions', 'head'])
            ->where('management_period_id', $period->getKey())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $positions = Position::query()
            ->with(['department', 'division'])
            ->where('management_period_id', $period->getKey())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $byPosition = $this->assignmentsOf($period)->groupBy('position_id');

        $activeByPosition = $byPosition->map(
            fn (Collection $rows) => $rows->filter(fn (PositionAssignment $row) => $this->isActive($row))->values()
        );

        $historyByPosition = $byPosition->map(
            fn (Collection $rows) => $rows->reject(fn (PositionAssignment $row) => $this->isActive($row))->values()
        );

        $coreSlugs = PositionTier::coreSlugs();
        $core = $positions
            ->filter(fn (Position $p) => in_array($p->tier, $coreSlugs, true) || ($p->department_id === null && $p->division_id === null))
            ->sortBy('sort_order')
            ->values();

        $departmentPositions = $positions
            ->filter(fn (Position $p) => $p->department_id !== null)
            ->sortBy([['sort_order', 'asc'], ['name', 'asc']])
            ->groupBy('department_id');

        return view('admin.management.index', [
            'period' => $period,
            'core' => $core,
            'positions' => $positions,
            'departments' => $departments,
            'byPosition' => $activeByPosition,
            'historyByPosition' => $historyByPosition,
            'departmentPositions' => $departmentPositions,
            'positionOptions' => $positions->mapWithKeys(fn (Position $p) => [
                $p->getKey() => $p->name . ($p->department?->name ? ' — ' . $p->department->name : ''),
            ])->all(),
            'memberOptions' => $this->memberOptions(),
            'tiers' => $this->tierOptions(),
            'tierRows' => $this->tierRows(),
            'divisionsByDepartment' => $departments->mapWithKeys(
                fn (Department $d) => [$d->getKey() => $d->divisions->sortBy('sort_order')->pluck('name', 'id')->all()]
            ),
        ]);
    }

    // ------------------------------------------------------------------ positions

    public function createPosition(Request $request): View
    {
        $period = ManagementPeriod::current();

        abort_if($period === null, 403, 'Aktifkan satu periode terlebih dahulu sebelum menambah jabatan.');

        return view('admin.management.positions.create', [
            'position' => new Position(['management_period_id' => $period->getKey(), 'is_published' => true, 'sort_order' => 0]),
            'period' => $period,
            'tiers' => $this->tierOptions(),
            'tierRows' => $this->tierRows(),
            'departmentOptions' => $this->departmentOptions($period),
            'divisionOptions' => $this->divisionOptions($period),
            'parentOptions' => $this->parentOptions($period),
        ]);
    }

    public function storePosition(Request $request): RedirectResponse
    {
        $period = ManagementPeriod::current();

        if ($period === null) {
            return back()->with('error', 'Belum ada periode aktif. Aktifkan periode melalui menu Periode.');
        }

        $data = $request->validate($this->positionRules($period));
        $data = $this->cleanScopes($data);

        $position = Position::create($data + ['management_period_id' => $period->getKey()]);

        audit('create', 'Menambah jabatan ' . $position->name . ' pada periode ' . $period->name, $position);

        return redirect()->route('admin.management.index')
            ->with('success', 'Jabatan ' . $position->name . ' ditambahkan.');
    }

    public function editPosition(Request $request, Position $position): View
    {
        $period = $position->period ?? ManagementPeriod::current();

        return view('admin.management.positions.edit', [
            'position' => $position,
            'period' => $period,
            'tiers' => $this->tierOptions(),
            'tierRows' => $this->tierRows(),
            'departmentOptions' => $this->departmentOptions($period),
            'divisionOptions' => $this->divisionOptions($period),
            'parentOptions' => $this->parentOptions($period, $position),
        ]);
    }

    public function updatePosition(Request $request, Position $position): RedirectResponse
    {
        $data = $request->validate($this->positionRules($position->period ?? ManagementPeriod::current(), $position));
        $data = $this->cleanScopes($data);

        $position->update($data);

        audit('update', 'Mengubah jabatan ' . $position->name, $position);

        return redirect()->route('admin.management.index')
            ->with('success', 'Jabatan ' . $position->name . ' diperbarui.');
    }

    public function destroyPosition(Request $request, Position $position): RedirectResponse
    {
        $position->loadMissing('period');

        if ($position->period?->status === 'archived') {
            return back()->with('error', 'Jabatan pada periode yang sudah diarsipkan tidak dapat dihapus.');
        }

        $active = $position->assignments()->where(function ($q): void {
            $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', now()->toDateString());
        })->count();

        if ($active > 0) {
            return back()->with('error', sprintf(
                'Jabatan %s masih dipegang %d pengurus. Lepas penugasannya melalui papan kepengurusan sebelum menghapus jabatan.',
                $position->name,
                $active
            ));
        }

        $name = $position->name;

        // Relasi position_assignments memiliki cascadeOnDelete, sehingga riwayat pada periode aktif ikut terhapus bersih.
        $position->delete();

        audit('delete', 'Menghapus jabatan ' . $name, $position);

        return redirect()->route('admin.management.index')->with('success', 'Jabatan ' . $name . ' dihapus.');
    }

    // ------------------------------------------------------------------ assignment

    public function assign(Request $request): RedirectResponse
    {
        $period = ManagementPeriod::current();

        if ($period === null) {
            return back()->with('error', 'Belum ada periode aktif; penugasan hanya dapat dilakukan pada periode aktif.');
        }

        $data = $request->validate([
            'position_id' => ['required', 'integer', Rule::exists('positions', 'id')->where('management_period_id', $period->getKey())],
            'member_id' => ['required', 'integer', Rule::exists('members', 'id')->whereNull('deleted_at')],
            'started_at' => ['nullable', 'date'],
            'ended_at' => ['nullable', 'date', 'after:started_at', 'after_or_equal:today'],
        ], [], ['position_id' => 'jabatan', 'member_id' => 'anggota']);

        $position = Position::findOrFail($data['position_id']);
        $member = Member::findOrFail($data['member_id']);

        // Index unique (position_id, member_id, management_period_id) melarang duplikasi baris,
        // jadi penugasan lama yang sudah berakhir dipulihkan, bukan ditambahkan baru.
        $existing = PositionAssignment::query()
            ->where('position_id', $position->getKey())
            ->where('member_id', $member->getKey())
            ->where('management_period_id', $period->getKey())
            ->first();

        if ($existing && $this->isActive($existing)) {
            return back()->with('error', sprintf('%s sudah menjabat sebagai %s pada periode ini.', $member->full_name, $position->name));
        }

        $replaced = 0;

        if (in_array($position->tier, PositionTier::singleHolderSlugs(), true)) {
            $replaced = PositionAssignment::query()
                ->where('position_id', $position->getKey())
                ->where('management_period_id', $period->getKey())
                ->where('id', '!=', $existing?->getKey())
                ->where(function ($q): void {
                    $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', now()->toDateString());
                })
                ->update(['ended_at' => now()->subDay()->toDateString()]);
        }

        $payload = [
            'started_at' => $data['started_at'] ?? $period->start_date?->toDateString() ?? now()->toDateString(),
            'ended_at' => $data['ended_at'] ?? $period->end_date?->toDateString(),
        ];

        if ($existing) {
            $existing->update($payload);
            $assignment = $existing;
        } else {
            $assignment = PositionAssignment::create($payload + [
                'position_id' => $position->getKey(),
                'member_id' => $member->getKey(),
                'management_period_id' => $period->getKey(),
            ]);
        }

        $this->syncHead($position, $member->getKey());

        audit('create', sprintf('Menugaskan %s sebagai %s (%s)', $member->full_name, $position->name, $period->name), $assignment);

        $notes = [];

        if ($existing) {
            $notes[] = 'riwayat penugasan lama dipulihkan';
        }

        if ($replaced > 0) {
            $notes[] = $replaced . ' pemegang sebelumnya diakhiri otomatis';
        }

        return back()->with('success', $member->full_name . ' kini menjabat ' . $position->name
            . ($notes ? ' — ' . implode(', ', $notes) . '.' : '.'));
    }

    /**
     * Melepas/menghapus penugasan dari jabatan. Pada periode aktif atau draft, baris penugasan
     * langsung dihapus agar pemegang segera hilang dari papan kepengurusan dan jabatan kosong
     * bisa dihapus. Untuk periode yang sudah diarsipkan, riwayat tetap dipertahankan dengan
     * mengakhiri tanggalnya per kemarin agar tidak lagi berstatus aktif.
     */
    public function unassign(Request $request, PositionAssignment $assignment): RedirectResponse
    {
        $assignment->loadMissing(['position', 'member', 'period']);

        $position = $assignment->position;
        $member = $assignment->member;
        $archivedPeriod = $assignment->period?->status === 'archived';

        if ($archivedPeriod) {
            $assignment->update(['ended_at' => now()->subDay()->toDateString()]);
            $message = sprintf('Penugasan %s sebagai %s pada periode arsip diakhiri; riwayat tetap tersimpan.',
                $member?->full_name ?? 'anggota', $position?->name ?? 'jabatan');
        } else {
            $assignment->delete();
            $message = sprintf('Penugasan %s sebagai %s berhasil dihapus.',
                $member?->full_name ?? 'anggota', $position?->name ?? 'jabatan');
        }

        if ($position !== null && $member !== null) {
            $this->clearHead($position, $member->getKey());
        }

        audit('delete', $message, $assignment);

        return back()->with('success', $message);
    }

    // ------------------------------------------------------------------ helpers

    /** @return Collection<int, PositionAssignment> */
    private function assignmentsOf(ManagementPeriod $period): Collection
    {
        return PositionAssignment::query()
            ->with(['member', 'position'])
            ->where('management_period_id', $period->getKey())
            ->get();
    }

    private function isActive(PositionAssignment $assignment): bool
    {
        return $assignment->ended_at === null || $assignment->ended_at->gte(now()->toDateString());
    }

    /**
     * Kepala departemen/divisi yang baru ditugaskan langsung menjadi penanggung jawab struktur.
     */
    private function syncHead(Position $position, int $memberId): void
    {
        if ($position->tier === 'kepala_departemen' && $position->department_id) {
            Department::where('id', $position->department_id)->update(['head_member_id' => $memberId]);
        }

        if ($position->tier === 'kepala_divisi' && $position->division_id) {
            Division::where('id', $position->division_id)->update(['head_member_id' => $memberId]);
        }
    }

    private function clearHead(Position $position, int $memberId): void
    {
        if ($position->tier === 'kepala_departemen' && $position->department_id) {
            Department::where('id', $position->department_id)
                ->where('head_member_id', $memberId)
                ->update(['head_member_id' => null]);
        }

        if ($position->tier === 'kepala_divisi' && $position->division_id) {
            Division::where('id', $position->division_id)
                ->where('head_member_id', $memberId)
                ->update(['head_member_id' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function positionRules(?ManagementPeriod $period, ?Position $position = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required', 'string', 'max:40',
                Rule::unique('positions', 'code')->where('management_period_id', $period?->getKey())->ignore($position?->getKey()),
            ],
            'tier' => ['required', 'string', Rule::exists('position_tiers', 'slug')],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')
                ->where('management_period_id', $period?->getKey())],
            'division_id' => ['nullable', 'integer', Rule::exists('divisions', 'id')
                ->where('management_period_id', $period?->getKey())],
            'parent_id' => ['nullable', 'integer', Rule::exists('positions', 'id')
                ->where('management_period_id', $period?->getKey())],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_published' => ['required', 'boolean'],
        ];
    }

    /**
     * Rapikan cakupan jabatan: jabatan inti tidak menempel pada departemen/divisi, dan kepala
     * divisi selalu membawa induk departemennya supaya papan kepengurusan konsisten.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function cleanScopes(array $data): array
    {
        $data += ['department_id' => null, 'division_id' => null, 'parent_id' => null, 'sort_order' => 0, 'is_published' => 1];

        $data['sort_order'] = (int) $data['sort_order'];
        $data['is_published'] = (bool) $data['is_published'];
        $data['parent_id'] = $data['parent_id'] ?: null;

        if (in_array($data['tier'], PositionTier::coreSlugs(), true)) {
            $data['department_id'] = null;
            $data['division_id'] = null;
        }

        if ($data['tier'] !== 'kepala_divisi') {
            $data['division_id'] = null;
        }

        if ($data['tier'] === 'kepala_divisi' && $data['division_id']) {
            $division = Division::find($data['division_id']);

            if ($division !== null) {
                $data['department_id'] = $division->department_id;
            }
        }

        if ($data['tier'] === 'kepala_departemen') {
            $data['division_id'] = null;
        }

        if ($data['tier'] === 'pengurus' || $data['tier'] === 'anggota') {
            $data['department_id'] = $data['department_id'] ?: null;
        }

        return $data;
    }

    /** @return array<int, string> */
    private function departmentOptions(?ManagementPeriod $period): array
    {
        if ($period === null) {
            return [];
        }

        return Department::query()
            ->where('management_period_id', $period->getKey())
            ->orderBy('sort_order')
            ->pluck('name', 'id')
            ->all();
    }

    /** @return array<int, string> */
    private function divisionOptions(?ManagementPeriod $period): array
    {
        if ($period === null) {
            return [];
        }

        return Division::query()
            ->with('department')
            ->where('management_period_id', $period->getKey())
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Division $division) => [
                $division->getKey() => ($division->department?->name ? $division->department->name . ' / ' : '') . $division->name,
            ])
            ->all();
    }

    /** @return array<int, string> */
    private function parentOptions(?ManagementPeriod $period, ?Position $exclude = null): array
    {
        if ($period === null) {
            return [];
        }

        return Position::query()
            ->where('management_period_id', $period->getKey())
            ->when($exclude, fn ($q) => $q->where('id', '!=', $exclude->getKey()))
            ->orderBy('sort_order')
            ->pluck('name', 'id')
            ->all();
    }

    /** @return array<string, string> */
    private function tierOptions(): array
    {
        return PositionTier::options() ?: self::TIERS;
    }

    /** @return Collection<int, PositionTier> */
    private function tierRows(): Collection
    {
        return PositionTier::query()
            ->withCount('positions')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /** @return array<int, string> */
    private function memberOptions(): array
    {
        return Member::query()
            ->where('status', 'aktif')
            ->orderBy('full_name')
            ->get()
            ->mapWithKeys(fn (Member $member) => [$member->getKey() => $member->full_name . ' — ' . $member->nim])
            ->all();
    }
}
