<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\AchievementCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * CRUD kategori Prestasi (Konten → Prestasi → Kategori).
 *
 * achievements.category menyimpan slug, jadi slug tidak boleh berubah saat nama
 * diedit dan kategori yang masih dipakai tidak boleh dihapus.
 */
class AchievementCategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('achievement_categories', 'name')],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $category = AchievementCategory::create([
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug($validated['name']),
            'color' => $validated['color'],
            'sort_order' => ((int) AchievementCategory::query()->max('sort_order')) + 1,
        ]);

        audit('create', 'Menambah kategori prestasi: ' . $category->name, $category);

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function update(Request $request, AchievementCategory $achievementCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('achievement_categories', 'name')->ignore($achievementCategory->getKey())],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        // Slug dipertahankan: prestasi lama menunjuk ke slug ini.
        $achievementCategory->update([
            'name' => $validated['name'],
            'color' => $validated['color'],
        ]);

        audit('update', 'Mengubah kategori prestasi: ' . $achievementCategory->name, $achievementCategory);

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroy(AchievementCategory $achievementCategory): RedirectResponse
    {
        $used = Achievement::withTrashed()->where('category', $achievementCategory->slug)->exists();

        if ($used) {
            audit('delete', 'Percobaan menghapus kategori prestasi terpakai: ' . $achievementCategory->name, $achievementCategory);

            return redirect()->route('admin.achievements.index')->with(
                'error',
                'Kategori masih dipakai prestasi, tidak dapat dihapus.'
            );
        }

        $name = $achievementCategory->name;
        $achievementCategory->delete();

        audit('delete', 'Menghapus kategori prestasi: ' . $name);

        return redirect()->route('admin.achievements.index')->with('success', 'Kategori dihapus.');
    }

    private function uniqueSlug(string $source): string
    {
        $base = Str::slug($source) ?: Str::random(8);
        $slug = $base;
        $i = 2;

        while (AchievementCategory::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
