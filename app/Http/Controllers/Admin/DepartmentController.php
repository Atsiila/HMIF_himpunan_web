<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Division;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\Position;
use App\Models\PositionAssignment;
use App\Services\FileStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    // ------------------------------------------------------------------ list

    public function index(Request $request): View
    {
        $period = ManagementPeriod::current();

        if ($period === null) {
            return view('admin.departments.index', [
                'period' => null,
                'departments' => collect(),
                'totals' => ['departments' => 0, 'divisions' => 0, 'positions' => 0, 'members' => 0],
            ]);
        }

        $search = trim((string) $request->query('q'));

        $departments = Department::query()
            ->withCount(['divisions', 'positions'])
            ->with('head')
            ->where('management_period_id', $period->getKey())
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $search) . '%';

                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('code', 'like', $like));
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Ringkasan kartu: jumlah anggota dihitung dari penugasan pada jabatan departemen/divisinya.
        $departments->each(function (Department $department): void {
            $department->setAttribute('member_count', $this->departmentMemberQuery($department)->count());
        });

        return view('admin.departments.index', [
            'period' => $period,
            'departments' => $departments,
            'totals' => [
                'departments' => $departments->count(),
                'divisions' => Division::where('management_period_id', $period->getKey())->count(),
                'positions' => Position::where('management_period_id', $period->getKey())->count(),
                'members' => $this->periodMemberCount($period),
            ],
        ]);
    }

    // ------------------------------------------------------------------ create & store

    public function create(): View
    {
        $period = ManagementPeriod::current();

        abort_if($period === null, 403, 'Aktifkan periode terlebih dahulu sebelum menambah departemen.');

        return view('admin.departments.create', [
            'department' => new Department(['management_period_id' => $period->getKey(), 'sort_order' => 0, 'is_published' => true]),
            'period' => $period,
            'memberOptions' => $this->memberOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $period = ManagementPeriod::current();

        if ($period === null) {
            return back()->with('error', 'Belum ada periode aktif, departemen tidak dapat dibuat.');
        }

        $data = $request->validate($this->departmentRules(null, $period));

        $data['management_period_id'] = $period->getKey();
        $data['slug'] = $this->uniqueSlug($request->input('slug') ?: $request->input('name'), $period);

        if ($request->hasFile('logo')) {
            $data['logo'] = FileStorage::store($request->file('logo'), 'departments', 'image');
        } else {
            unset($data['logo']);
        }

        $department = Department::create($data);

        audit('create', 'Membuat departemen ' . $department->name . ' (' . $department->code . ')', $department);

        return redirect()->route('admin.departments.show', $department)
            ->with('success', 'Departemen ' . $department->name . ' dibuat.');
    }

    // ------------------------------------------------------------------ show

    public function show(Department $department): View
    {
        $department->load(['period', 'head']);

        $divisions = $department->divisions()
            ->withCount('positions')
            ->with('head')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $positions = Position::query()
            ->with(['division', 'assignments' => fn ($q) => $q
                ->with('member')
                ->where(function ($w): void {
                    $w->whereNull('ended_at')->orWhereDate('ended_at', '>=', now()->toDateString());
                })])
            ->where('department_id', $department->getKey())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.departments.show', [
            'department' => $department,
            'divisions' => $divisions,
            'positions' => $positions,
            'members' => $this->departmentMemberQuery($department)->orderBy('full_name')->get(),
            'programs' => $department->programs()->with('pic')->latest('start_date')->limit(15)->get(),
            'events' => $department->events()->latest('start_at')->limit(15)->get(),
            'memberOptions' => $this->memberOptions(),
            'divisionOptions' => $divisions->pluck('name', 'id')->all(),
            'period' => $department->period,
        ]);
    }

    // ------------------------------------------------------------------ edit & update

    public function edit(Department $department): View
    {
        return view('admin.departments.edit', [
            'department' => $department,
            'period' => $department->period ?? ManagementPeriod::current(),
            'memberOptions' => $this->memberOptions(),
        ]);
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate($this->departmentRules($department, $department->period));

        $slugSource = $request->input('slug') ?: $request->input('name');

        if ($slugSource && Str::slug($slugSource) !== $department->slug) {
            $data['slug'] = $this->uniqueSlug($slugSource, $department->period, $department);
        } else {
            unset($data['slug']);
        }

        if ($request->hasFile('logo')) {
            FileStorage::delete($department->logo);
            $data['logo'] = FileStorage::store($request->file('logo'), 'departments', 'image');
        } else {
            unset($data['logo']);
        }

        $department->update($data);

        audit('update', 'Mengubah departemen ' . $department->name, $department);

        return redirect()->route('admin.departments.show', $department)
            ->with('success', 'Perubahan departemen tersimpan.');
    }

    // ------------------------------------------------------------------ delete

    public function destroy(Request $request, Department $department): RedirectResponse
    {
        $held = PositionAssignment::query()
            ->join('positions', 'positions.id', '=', 'position_assignments.position_id')
            ->where('positions.department_id', $department->getKey())
            ->where('positions.division_id', null)
            ->where(function ($q): void {
                $q->whereNull('position_assignments.ended_at')
                    ->orWhereDate('position_assignments.ended_at', '>=', now()->toDateString());
            })
            ->count();

        if ($held > 0) {
            return back()->with('error', sprintf(
                'Departemen %s masih memiliki %d jabatan dengan pemegang aktif. Lepas penugasan melalui papan kepengurusan sebelum menghapus.',
                $department->name,
                $held
            ));
        }

        if ($department->positions()->has('assignments')->exists()) {
            return back()->with('error', 'Departemen ' . $department->name . ' masih punya riwayat penugasan pada jabatannya. Riwayat dipertahankan, jadi departemen tidak dapat dihapus.');
        }

        $name = $department->name;

        $department->delete();

        audit('delete', 'Menghapus (arsip) departemen ' . $name, $department);

        return redirect()->route('admin.departments.index')->with('success', 'Departemen ' . $name . ' dipindahkan ke arsip.');
    }

    // ------------------------------------------------------------------ divisions

    public function storeDivision(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate($this->divisionRules($department));

        if ($request->hasFile('image')) {
            $data['image'] = FileStorage::store($request->file('image'), 'divisions', 'image');
        } else {
            unset($data['image']);
        }

        $division = Division::create($data + [
            'department_id' => $department->getKey(),
            'management_period_id' => $department->management_period_id,
        ]);

        audit('create', 'Membuat divisi ' . $division->name . ' di departemen ' . $department->name, $division);

        return redirect()->route('admin.departments.show', $department)
            ->with('success', 'Divisi ' . $division->name . ' ditambahkan.');
    }

    public function updateDivision(Request $request, Division $division): RedirectResponse
    {
        $department = $division->department;

        $data = $request->validate($this->divisionRules($department, $division));

        if ($request->hasFile('image')) {
            FileStorage::delete($division->image);
            $data['image'] = FileStorage::store($request->file('image'), 'divisions', 'image');
        } else {
            unset($data['image']);
        }

        $division->update($data);

        audit('update', 'Mengubah divisi ' . $division->name, $division);

        return redirect()->route('admin.departments.show', $division->department_id)
            ->with('success', 'Divisi ' . $division->name . ' diperbarui.');
    }

    public function destroyDivision(Request $request, Division $division): RedirectResponse
    {
        $departmentId = $division->department_id;
        $name = $division->name;

        $held = PositionAssignment::query()
            ->join('positions', 'positions.id', '=', 'position_assignments.position_id')
            ->where('positions.division_id', $division->getKey())
            ->where(function ($q): void {
                $q->whereNull('position_assignments.ended_at')
                    ->orWhereDate('position_assignments.ended_at', '>=', now()->toDateString());
            })
            ->count();

        if ($held > 0) {
            return back()->with('error', sprintf(
                'Divisi %s masih memegang %d penugasan aktif. Lepas penugasan tersebut terlebih dahulu.',
                $name,
                $held
            ));
        }

        if ($division->positions()->has('assignments')->exists()) {
            return back()->with('error', 'Divisi ' . $name . ' memiliki jabatan dengan riwayat penugasan sehingga tidak dapat dihapus.');
        }

        $division->delete();

        audit('delete', 'Menghapus (arsip) divisi ' . $name, $division);

        return redirect()->route('admin.departments.show', $departmentId)
            ->with('success', 'Divisi ' . $name . ' dipindahkan ke arsip.');
    }

    // ------------------------------------------------------------------ helpers

    /**
     * Anggota departemen = pemegang jabatan milik departemen ini, termasuk jabatan di divisinya.
     *
     * @return Builder<Member>
     */
    private function departmentMemberQuery(Department $department): Builder
    {
        $divisionIds = $department->divisions()->pluck('id');

        $memberIds = PositionAssignment::query()
            ->join('positions', 'positions.id', '=', 'position_assignments.position_id')
            ->where(function ($q) use ($department, $divisionIds): void {
                $q->where('positions.department_id', $department->getKey())
                    ->orWhereIn('positions.division_id', $divisionIds);
            })
            ->where(function ($q): void {
                $q->whereNull('position_assignments.ended_at')
                    ->orWhereDate('position_assignments.ended_at', '>=', now()->toDateString());
            })
            ->distinct()
            ->pluck('position_assignments.member_id');

        return Member::query()->whereIn('id', $memberIds);
    }

    private function periodMemberCount(ManagementPeriod $period): int
    {
        return PositionAssignment::query()
            ->where('management_period_id', $period->getKey())
            ->where(function ($q): void {
                $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', now()->toDateString());
            })
            ->distinct()
            ->count('member_id');
    }

    /**
     * @return array<string, mixed>
     */
    private function departmentRules(?Department $department, ?ManagementPeriod $period): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required', 'string', 'max:20',
                Rule::unique('departments', 'code')->where('management_period_id', $period?->getKey())->ignore($department?->getKey()),
            ],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('departments', 'slug')->ignore($department?->getKey())],
            'description' => ['nullable', 'string', 'max:2000'],
            'head_member_id' => ['nullable', 'integer', Rule::exists('members', 'id')->whereNull('deleted_at')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_published' => ['required', 'boolean'],
            'logo' => ['nullable', ...FileStorage::validationRules('image')],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function divisionRules(?Department $department, ?Division $division = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required', 'string', 'max:20',
                Rule::unique('divisions', 'code')->where('department_id', $department?->getKey())->ignore($division?->getKey()),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'head_member_id' => ['nullable', 'integer', Rule::exists('members', 'id')->whereNull('deleted_at')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_published' => ['required', 'boolean'],
            'image' => ['nullable', ...FileStorage::validationRules('image')],
        ];
    }

    /**
     * Slug departemen berlaku global, jadi kode periode ikut ditempel lalu diberi angka bila bentrok.
     */
    private function uniqueSlug(string $source, ?ManagementPeriod $period, ?Department $except = null): string
    {
        $base = Str::slug($source) . ($period ? '-' . Str::lower($period->code) : '');
        $slug = $base;
        $i = 1;

        while (Department::withTrashed()
            ->where('slug', $slug)
            ->when($except, fn ($q) => $q->where('id', '!=', $except->getKey()))
            ->exists()
        ) {
            $i++;
            $slug = $base . '-' . $i;
        }

        return $slug;
    }

    /** @return array<int, string> */
    private function memberOptions(): array
    {
        return Member::query()
            ->orderBy('full_name')
            ->get()
            ->mapWithKeys(fn (Member $member) => [$member->getKey() => $member->full_name . ' — ' . $member->nim])
            ->all();
    }
}
