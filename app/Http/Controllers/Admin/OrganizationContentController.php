<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrganizationMilestone;
use App\Models\OrganizationStatement;
use App\Services\FileStorage;
use App\Support\Html;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Profil organisasi content that the public website reads:
 *  - organization_statements: visi / misi / tujuan / nilai (type enum + sort_order + is_published)
 *  - organization_milestones : sejarah organisasi (year, title, description, image)
 *
 * The route file exposes POST only, so `storeStatement`/`storeMilestone` double as
 * the update action: send the hidden `id` to edit an existing row.
 */
class OrganizationContentController extends Controller
{
    public const STATEMENT_TYPES = [
        'visi' => ['label' => 'Visi', 'icon' => 'bi-eye'],
        'misi' => ['label' => 'Misi', 'icon' => 'bi-list-check'],
        'tujuan' => ['label' => 'Tujuan', 'icon' => 'bi-bullseye'],
        'nilai' => ['label' => 'Nilai', 'icon' => 'bi-heart'],
    ];

    public function index(): View
    {
        $statements = OrganizationStatement::query()
            ->orderBy('type')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('type');

        return view('admin.organization.index', [
            'statements' => $statements,
            'types' => self::STATEMENT_TYPES,
            'milestones' => OrganizationMilestone::query()
                ->orderByDesc('year')
                ->orderBy('sort_order')
                ->get(),
            'maxYear' => (int) (OrganizationMilestone::query()->max('year') ?: date('Y')),
        ]);
    }

    public function storeStatement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id' => ['nullable', 'integer', 'exists:organization_statements,id'],
            'type' => ['required', Rule::in(array_keys(self::STATEMENT_TYPES))],
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:8000'],
            'icon' => ['nullable', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_published' => ['required', 'boolean'],
        ]);

        $payload = [
            'type' => $validated['type'],
            'title' => $validated['title'] ?? null,
            // Cleaned like every other free-text field that reaches a browser.
            'content' => Html::sanitize($validated['content']),
            'icon' => ($validated['icon'] ?? null) ?: (self::STATEMENT_TYPES[$validated['type']]['icon']),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_published' => $request->boolean('is_published'),
        ];

        if ($id = $validated['id'] ?? null) {
            $statement = OrganizationStatement::findOrFail($id);
            $statement->update($payload);
            audit('update', 'Mengubah konten organisasi (' . $payload['type'] . ')', $statement);

            return back()->with('success', 'Konten diperbarui.');
        }

        $statement = OrganizationStatement::create($payload);
        audit('create', 'Menambah konten organisasi (' . $payload['type'] . ')', $statement);

        return back()->with('success', 'Konten ditambahkan.');
    }

    public function destroyStatement(OrganizationStatement $statement): RedirectResponse
    {
        $statement->delete();

        audit('delete', 'Menghapus konten organisasi (' . $statement->type . ')', $statement);

        return back()->with('success', 'Konten dihapus.');
    }

    public function storeMilestone(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id' => ['nullable', 'integer', 'exists:organization_milestones,id'],
            'year' => ['required', 'integer', 'min:1945', 'max:' . (date('Y') + 5)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:4000'],
            'image' => array_merge(['nullable', 'file'], FileStorage::validationRules('image')),
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_published' => ['required', 'boolean'],
        ]);

        $milestone = $validated['id'] ? OrganizationMilestone::findOrFail($validated['id']) : null;

        $payload = [
            'year' => $validated['year'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_published' => $request->boolean('is_published'),
        ];

        if ($request->hasFile('image')) {
            if ($milestone) {
                FileStorage::delete($milestone->image);
            }

            $payload['image'] = FileStorage::store($request->file('image'), 'sejarah', 'image');
        }

        if ($milestone) {
            $milestone->update($payload);
            audit('update', 'Mengubah sejarah organisasi tahun ' . $payload['year'], $milestone);

            return back()->with('success', 'Kronologi diperbarui.');
        }

        $milestone = OrganizationMilestone::create($payload);
        audit('create', 'Menambah kronologi sejarah tahun ' . $payload['year'], $milestone);

        return back()->with('success', 'Kronologi ditambahkan.');
    }

    public function destroyMilestone(OrganizationMilestone $milestone): RedirectResponse
    {
        FileStorage::delete($milestone->image);
        $milestone->delete();

        audit('delete', 'Menghapus kronologi sejarah tahun ' . $milestone->year, $milestone);

        return back()->with('success', 'Kronologi dihapus.');
    }
}
