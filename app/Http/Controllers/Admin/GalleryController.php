<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Services\FileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public photo gallery (Konten → Galeri).
 *
 * gallery_albums: title, slug, description, category, event_id, cover, is_published, created_by.
 * gallery_photos : gallery_album_id, image_path, caption, sort_order.
 */
class GalleryController extends Controller
{
    public const CATEGORIES = [
        'kegiatan' => 'Kegiatan',
        'prestasi' => 'Prestasi',
        'pengembangan diri' => 'Pengembangan Diri',
        'dokumentasi' => 'Dokumentasi Sekretariat',
    ];

    public function index(Request $request): View
    {
        $query = GalleryAlbum::query()
            ->with(['photos' => fn ($q) => $q->orderBy('sort_order')->limit(1), 'event:id,title'])
            ->withCount('photos')
            ->latest('created_at');

        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }

        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
        }

        if ($request->query('status') === 'published') {
            $query->where('is_published', true);
        } elseif ($request->query('status') === 'draft') {
            $query->where('is_published', false);
        }

        return view('admin.gallery.index', [
            'albums' => $query->paginate(9)->withQueryString(),
            'categories' => self::CATEGORIES,
            'photoTotal' => GalleryPhoto::query()->count(),
            'publishedTotal' => GalleryAlbum::query()->where('is_published', true)->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.gallery.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $album = GalleryAlbum::create([
            'title' => $validated['title'],
            'slug' => $this->uniqueSlug(($validated['slug'] ?? null) ?: $validated['title']),
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'],
            'event_id' => $validated['event_id'] ?? null,
            'cover' => $request->hasFile('cover') ? FileStorage::store($request->file('cover'), 'galeri', 'image') : null,
            'is_published' => $request->boolean('is_published'),
            'created_by' => $request->user()->getKey(),
        ]);

        audit('create', 'Membuat album galeri: ' . $album->title, $album);

        return redirect()->route('admin.gallery.edit', $album)
            ->with('success', 'Album dibuat. Sekarang unggah foto-fotonya.');
    }

    public function edit(GalleryAlbum $album): View
    {
        $album->load(['photos' => fn ($q) => $q->orderBy('sort_order'), 'event:id,title']);

        return view('admin.gallery.edit', ['album' => $album] + $this->formData());
    }

    public function update(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $payload = [
            'title' => $validated['title'],
            'slug' => $this->uniqueSlug(($validated['slug'] ?? null) ?: $validated['title'], $album->getKey()),
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'],
            'event_id' => $validated['event_id'] ?? null,
            'is_published' => $request->boolean('is_published'),
        ];

        if ($request->hasFile('cover')) {
            FileStorage::delete($album->cover);
            $payload['cover'] = FileStorage::store($request->file('cover'), 'galeri', 'image');
        }

        $album->update($payload);

        audit('update', 'Mengubah album galeri: ' . $album->title, $album);

        return redirect()->route('admin.gallery.edit', $album)->with('success', 'Album diperbarui.');
    }

    public function destroy(GalleryAlbum $album): RedirectResponse
    {
        foreach ($album->photos as $photo) {
            FileStorage::delete($photo->image_path);
        }

        FileStorage::delete($album->cover);
        $album->delete();

        audit('delete', 'Menghapus album galeri: ' . $album->title, $album);

        return redirect()->route('admin.gallery.index')->with('success', 'Album beserta fotonya dihapus.');
    }

    /**
     * Many images at once: `images[]` plus an optional parallel `captions[]`.
     */
    public function storePhotos(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $validated = $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:20'],
            'images.*' => FileStorage::validationRules('image'),
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:255'],
        ]);

        $nextOrder = ((int) $album->photos()->max('sort_order')) + 1;
        $captions = $validated['captions'] ?? [];
        $stored = 0;

        foreach ($validated['images'] as $index => $file) {
            $path = FileStorage::store($file, 'galeri', 'image');

            $album->photos()->create([
                'image_path' => $path,
                'caption' => Str::limit(trim((string) ($captions[$index] ?? '')), 255, '') ?: null,
                'sort_order' => $nextOrder++,
            ]);

            $stored++;
        }

        if (! $album->cover) {
            $album->update(['cover' => $album->photos()->orderBy('sort_order')->value('image_path')]);
        }

        audit('create', "Mengunggah {$stored} foto ke album: " . $album->title, $album);

        return redirect()->route('admin.gallery.edit', $album)->with('success', "{$stored} foto berhasil diunggah.");
    }

    public function destroyPhoto(GalleryPhoto $photo): RedirectResponse
    {
        $album = $photo->album()->first();
        $path = $photo->image_path;

        FileStorage::delete($path);
        $photo->delete();

        if ($album && $album->cover === $path) {
            $album->update(['cover' => $album->photos()->orderBy('sort_order')->value('image_path')]);
        }

        audit('delete', 'Menghapus foto galeri #' . $photo->getKey(), $photo);

        return $album
            ? redirect()->route('admin.gallery.edit', $album)->with('success', 'Foto dihapus.')
            : redirect()->route('admin.gallery.index')->with('success', 'Foto dihapus.');
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'cover' => array_merge(['nullable', 'file'], FileStorage::validationRules('image')),
            'is_published' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        return [
            'categories' => self::CATEGORIES,
            'events' => Event::query()->orderByDesc('start_at')->pluck('title', 'id')->all(),
        ];
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: Str::random(8);
        $slug = $base;
        $i = 2;

        while (GalleryAlbum::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
