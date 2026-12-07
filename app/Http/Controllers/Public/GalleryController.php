<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index(Request $request)
    {
        $query = GalleryAlbum::query()
            ->where('is_published', true)
            ->withCount('photos')
            ->with(['photos' => fn ($q) => $q->orderBy('sort_order')->take(4), 'event']);

        if ($category = $request->string('kategori')->value()) {
            $query->where('category', $category);
        }

        $albums = $query->latest()->paginate(8)->withQueryString();

        return view('public.gallery.index', [
            'albums' => $albums,
            'categories' => GalleryAlbum::query()->where('is_published', true)->distinct()->pluck('category'),
            'active' => $category ?? 'all',
        ]);
    }

    public function show(Request $request, GalleryAlbum $album)
    {
        abort_unless($album->is_published, 404);

        $album->load(['photos' => fn ($q) => $q->orderBy('sort_order'), 'event']);

        return view('public.gallery.show', [
            'album' => $album,
            'others' => GalleryAlbum::query()
                ->where('is_published', true)
                ->whereKeyNot($album->getKey())
                ->when($album->category, fn (Builder $q) => $q->where('category', $album->category))
                ->withCount('photos')
                ->latest()
                ->take(4)
                ->get(),
        ]);
    }
}
