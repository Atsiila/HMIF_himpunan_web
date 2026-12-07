<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\User;
use App\Services\FileStorage;
use App\Support\Html;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public website editorial content (Konten → Berita & Artikel).
 *
 * `articles` columns used here: title, slug, excerpt, content, cover,
 * article_category_id, author_id, type, status, published_at, views, is_featured.
 */
class ArticleController extends Controller
{
    public const TYPES = ['berita' => 'Berita', 'artikel' => 'Artikel', 'pengumuman' => 'Pengumuman'];

    public const STATUSES = ['draft' => 'Draf', 'published' => 'Terbit'];

    public function index(Request $request): View
    {
        $query = Article::query()
            ->with(['category:id,name,color', 'author:id,name'])
            ->latest('created_at');

        foreach (['article_category_id' => 'category', 'type' => 'type', 'status' => 'status'] as $column => $param) {
            if ($value = $request->query($param)) {
                $query->where($column, $value);
            }
        }

        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('excerpt', 'like', "%{$search}%"));
        }

        return view('admin.articles.index', [
            'articles' => $query->paginate(10)->withQueryString(),
            'categories' => ArticleCategory::query()->orderBy('name')->pluck('name', 'id')->all(),
            'types' => self::TYPES,
            'statuses' => self::STATUSES,
            'featuredCount' => Article::query()->where('is_featured', true)->count(),
            'draftCount' => Article::query()->where('status', 'draft')->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.articles.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        $article = new Article($data);
        $article->slug = $this->uniqueSlug($request->input('slug') ?: $data['title']);

        if ($request->hasFile('cover')) {
            $article->cover = FileStorage::store($request->file('cover'), 'berita', 'image');
        }

        $article->views = 0;
        $article->save();

        audit('create', 'Membuat konten: ' . $article->title, $article);

        return redirect()->route('admin.articles.index')->with('success', 'Konten berhasil disimpan.');
    }

    public function edit(Article $article): View
    {
        return view('admin.articles.edit', ['article' => $article] + $this->formData());
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $data = $this->validateData($request);

        $slugSource = $request->input('slug') ?: $data['title'];
        $data['slug'] = $this->uniqueSlug($slugSource, $article->getKey());

        if ($request->hasFile('cover')) {
            FileStorage::delete($article->cover);
            $data['cover'] = FileStorage::store($request->file('cover'), 'berita', 'image');
        }

        $article->update($data);

        audit('update', 'Mengubah konten: ' . $article->title, $article);

        return redirect()->route('admin.articles.index')->with('success', 'Konten diperbarui.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        FileStorage::delete($article->cover);
        $article->delete();

        audit('delete', 'Menghapus konten: ' . $article->title, $article);

        return redirect()->route('admin.articles.index')->with('success', 'Konten dihapus.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $category = ArticleCategory::create([
            'name' => $validated['name'],
            'slug' => $this->uniqueCategorySlug($validated['name']),
            'color' => $validated['color'],
        ]);

        audit('create', 'Menambah kategori konten: ' . $category->name, $category);

        return back()->with('success', 'Kategori ditambahkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateData(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash'],
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'article_category_id' => ['nullable', 'integer', 'exists:article_categories,id'],
            'author_id' => ['nullable', 'integer', 'exists:users,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string', 'max:100000'],
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['required', 'boolean'],
            'cover' => array_merge(['nullable', 'file'], FileStorage::validationRules('image')),
        ]);

        return [
            'title' => $validated['title'],
            'type' => $validated['type'],
            'article_category_id' => $validated['article_category_id'] ?? null,
            'author_id' => ($validated['author_id'] ?? null) ?: $request->user()->getKey(),
            'excerpt' => ($validated['excerpt'] ?? null) ?: Html::toText($validated['content'], 500),
            // Cleaned on save: the database only ever holds allow-listed markup.
            'content' => Html::sanitize($validated['content']),
            'status' => $validated['status'],
            'published_at' => match (true) {
                $validated['status'] === 'published' => Carbon::parse(($validated['published_at'] ?? null) ?: 'now'),
                filled($validated['published_at'] ?? null) => Carbon::parse($validated['published_at']),
                default => null,
            },
            'is_featured' => $request->boolean('is_featured'),
        ];
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        return [
            'categories' => ArticleCategory::query()->orderBy('name')->pluck('name', 'id')->all(),
            'types' => self::TYPES,
            'statuses' => self::STATUSES,
            'authors' => User::query()->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    /** Slug is unique across the (soft-deletable) articles table. */
    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: Str::random(8);
        $slug = $base;
        $i = 2;

        while (true) {
            $exists = Article::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists();

            if (! $exists) {
                return $slug;
            }

            $slug = $base . '-' . $i++;
        }
    }

    private function uniqueCategorySlug(string $source): string
    {
        $base = Str::slug($source) ?: Str::random(8);
        $slug = $base;
        $i = 2;

        while (ArticleCategory::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
