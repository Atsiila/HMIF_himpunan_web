<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\AchievementCategory;
use App\Models\Department;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Services\FileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public achievement showcase (Konten → Prestasi).
 *
 * achievements: title, description, organizer, level, category, achieved_at,
 * member_id, department_id, image, is_published.
 */
class AchievementController extends Controller
{
    public const LEVELS = ['lokal' => 'Lokal', 'nasional' => 'Nasional', 'internasional' => 'Internasional'];

    public function index(Request $request): View
    {
        $query = Achievement::query()
            ->with(['member:id,full_name,nim', 'department:id,name'])
            ->latest('achieved_at');

        foreach (['level' => 'level', 'category' => 'category'] as $column => $param) {
            if ($value = $request->query($param)) {
                $query->where($column, $value);
            }
        }

        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('organizer', 'like', "%{$search}%"));
        }

        if ($request->query('published') === '1') {
            $query->where('is_published', true);
        }

        $year = (int) $request->query('year', (string) Carbon::now()->year);

        // Pemakaian dihitung termasuk prestasi yang di-soft-delete: kategori yang isinya
        // hanya prestasi trash tetap tidak boleh dihapus agar slug tidak menggantung.
        $usage = Achievement::withTrashed()->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')->pluck('total', 'category')->all();
        $categoryRows = AchievementCategory::orderBy('sort_order')->orderBy('name')->get()
            ->map(fn (AchievementCategory $c) => $c->setAttribute('used_by', $usage[$c->slug] ?? 0));

        return view('admin.achievements.index', [
            'achievements' => $query->paginate(10)->withQueryString(),
            'levels' => self::LEVELS,
            'categories' => $categoryRows->pluck('name', 'slug')->all(),
            'categoryRows' => $categoryRows,
            'stats' => [
                'total' => Achievement::query()->count(),
                'nasional' => Achievement::query()->where('level', 'nasional')->count(),
                'internasional' => Achievement::query()->where('level', 'internasional')->count(),
                'year' => Achievement::query()->whereYear('achieved_at', $year ?: Carbon::now()->year)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.achievements.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            $data['image'] = FileStorage::store($request->file('image'), 'prestasi', 'image');
        }

        $achievement = Achievement::create($data);

        audit('create', 'Mencatat prestasi: ' . $achievement->title, $achievement);

        return redirect()->route('admin.achievements.index')->with('success', 'Prestasi disimpan.');
    }

    public function edit(Achievement $achievement): View
    {
        return view('admin.achievements.edit', ['achievement' => $achievement] + $this->formData());
    }

    public function update(Request $request, Achievement $achievement): RedirectResponse
    {
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            FileStorage::delete($achievement->image);
            $data['image'] = FileStorage::store($request->file('image'), 'prestasi', 'image');
        }

        $achievement->update($data);

        audit('update', 'Mengubah prestasi: ' . $achievement->title, $achievement);

        return redirect()->route('admin.achievements.index')->with('success', 'Prestasi diperbarui.');
    }

    public function destroy(Achievement $achievement): RedirectResponse
    {
        FileStorage::delete($achievement->image);
        $achievement->delete();

        audit('delete', 'Menghapus prestasi: ' . $achievement->title, $achievement);

        return redirect()->route('admin.achievements.index')->with('success', 'Prestasi dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'level' => ['required', Rule::in(array_keys(self::LEVELS))],
            'category' => ['required', 'string', Rule::exists('achievement_categories', 'slug')],
            'achieved_at' => ['required', 'date', 'before_or_equal:today'],
            'member_id' => ['nullable', 'integer', 'exists:members,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'image' => array_merge(['nullable', 'file'], FileStorage::validationRules('image')),
            'is_published' => ['required', 'boolean'],
        ]);

        $validated['achieved_at'] = Carbon::parse($validated['achieved_at'])->format('Y-m-d');
        $validated['is_published'] = $request->boolean('is_published');

        return $validated;
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        $period = ManagementPeriod::current();

        return [
            'levels' => self::LEVELS,
            'categories' => AchievementCategory::options(),
            'members' => Member::query()
                ->where('status', 'aktif')
                ->orderBy('full_name')
                ->get()
                ->mapWithKeys(fn (Member $m) => [$m->getKey() => $m->full_name . ' — NIM ' . $m->nim])
                ->all(),
            'departments' => Department::query()
                ->when($period, fn ($q) => $q->where('management_period_id', $period->getKey()))
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
        ];
    }
}
