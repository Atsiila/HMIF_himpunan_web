<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partnership;
use App\Services\FileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public partnership / collaboration showcase (Konten Website → Kerja Sama).
 */
class PartnershipController extends Controller
{
    public function index(Request $request): View
    {
        $query = Partnership::query()
            ->orderBy('sort_order')
            ->orderByDesc('created_at');

        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }

        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%"));
        }

        if ($request->query('published') === '1') {
            $query->where('is_published', true);
        }

        return view('admin.partnerships.index', [
            'partnerships' => $query->paginate(12)->withQueryString(),
            'categories' => Partnership::CATEGORIES,
            'stats' => [
                'total' => Partnership::query()->count(),
                'published' => Partnership::query()->where('is_published', true)->count(),
                'draft' => Partnership::query()->where('is_published', false)->count(),
                'categories' => Partnership::query()->distinct('category')->count('category'),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.partnerships.create', [
            'categories' => Partnership::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if ($request->hasFile('logo')) {
            $data['logo'] = FileStorage::store($request->file('logo'), 'kerja-sama', 'image');
        }

        $partnership = Partnership::create($data);

        audit('create', 'Menambahkan kerja sama: ' . $partnership->name, $partnership);

        return redirect()->route('admin.partnerships.index')->with('success', 'Data kerja sama berhasil disimpan.');
    }

    public function edit(Partnership $partnership): View
    {
        return view('admin.partnerships.edit', [
            'partnership' => $partnership,
            'categories' => Partnership::CATEGORIES,
        ]);
    }

    public function update(Request $request, Partnership $partnership): RedirectResponse
    {
        $data = $this->validated($request);

        if ($request->hasFile('logo')) {
            FileStorage::delete($partnership->logo);
            $data['logo'] = FileStorage::store($request->file('logo'), 'kerja-sama', 'image');
        }

        $partnership->update($data);

        audit('update', 'Mengubah kerja sama: ' . $partnership->name, $partnership);

        return redirect()->route('admin.partnerships.index')->with('success', 'Data kerja sama berhasil diperbarui.');
    }

    public function destroy(Partnership $partnership): RedirectResponse
    {
        FileStorage::delete($partnership->logo);
        $partnership->delete();

        audit('delete', 'Menghapus kerja sama: ' . $partnership->name, $partnership);

        return redirect()->route('admin.partnerships.index')->with('success', 'Data kerja sama dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in(array_keys(Partnership::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:500'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'logo' => array_merge(['nullable', 'file'], FileStorage::validationRules('image')),
            'is_published' => ['required', 'boolean'],
        ]);

        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['is_published'] = $request->boolean('is_published');

        return $validated;
    }
}
