<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\PositionTier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * CRUD Tingkat Jabatan (Kepengurusan → Tingkat Jabatan).
 *
 * positions.tier menyimpan slug, sehingga slug dipertahankan saat nama diubah
 * dan tingkat yang masih dipakai jabatan tidak dapat dihapus.
 */
class PositionTierController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('position_tiers', 'name')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_core' => ['nullable', 'boolean'],
            'is_single_holder' => ['nullable', 'boolean'],
        ]);

        $tier = PositionTier::create([
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug($validated['name']),
            'is_core' => $request->boolean('is_core'),
            'is_single_holder' => $request->boolean('is_single_holder'),
            'sort_order' => isset($validated['sort_order'])
                ? (int) $validated['sort_order']
                : (((int) PositionTier::query()->max('sort_order')) + 1),
        ]);

        audit('create', 'Menambah tingkat jabatan: ' . $tier->name, $tier);

        return back()->with('success', 'Tingkat jabatan "' . $tier->name . '" ditambahkan.');
    }

    public function update(Request $request, PositionTier $positionTier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('position_tiers', 'name')->ignore($positionTier->getKey())],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_core' => ['nullable', 'boolean'],
            'is_single_holder' => ['nullable', 'boolean'],
        ]);

        // Slug tidak diubah agar jabatan lama tetap terhubung.
        $positionTier->update([
            'name' => $validated['name'],
            'is_core' => $request->boolean('is_core'),
            'is_single_holder' => $request->boolean('is_single_holder'),
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : $positionTier->sort_order,
        ]);

        audit('update', 'Mengubah tingkat jabatan: ' . $positionTier->name, $positionTier);

        return back()->with('success', 'Tingkat jabatan "' . $positionTier->name . '" diperbarui.');
    }

    public function destroy(PositionTier $positionTier): RedirectResponse
    {
        $used = Position::query()->where('tier', $positionTier->slug)->exists();

        if ($used) {
            return back()->with('error', 'Tingkat jabatan "' . $positionTier->name . '" masih dipakai jabatan, tidak dapat dihapus.');
        }

        $name = $positionTier->name;
        $positionTier->delete();

        audit('delete', 'Menghapus tingkat jabatan: ' . $name);

        return back()->with('success', 'Tingkat jabatan "' . $name . '" dihapus.');
    }

    private function uniqueSlug(string $source): string
    {
        $base = Str::slug($source, '_') ?: Str::random(8);
        $slug = Str::limit($base, 54, '');
        $i = 2;

        while (PositionTier::query()->where('slug', $slug)->exists()) {
            $slug = Str::limit($base, 50, '') . '_' . $i++;
        }

        return $slug;
    }
}
