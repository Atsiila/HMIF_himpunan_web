<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $articles = Article::query()
            ->published()
            ->with(['category', 'author'])
            ->when($request->string('kategori')->value(), function (Builder $q) use ($request) {
                $q->whereHas('category', fn (Builder $c) => $c->where('slug', $request->string('kategori')->value()));
            })
            ->when($request->string('jenis')->value(), fn (Builder $q) => $q->where('type', $request->string('jenis')->value()))
            ->when($request->string('q')->value(), function (Builder $q) use ($request) {
                $term = '%' . $request->string('q')->value() . '%';
                $q->where(fn (Builder $inner) => $inner->where('title', 'like', $term)->orWhere('excerpt', 'like', $term)->orWhere('content', 'like', $term));
            })
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('public.articles.index', [
            'articles' => $articles,
            'categories' => ArticleCategory::query()->orderBy('name')->get(),
            'populer' => Article::query()->published()->orderByDesc('views')->take(5)->get(),
        ]);
    }

    public function show(Request $request, Article $article)
    {
        // Syarat tampil disamakan dengan scope published(): artikel yang statusnya
        // sudah 'published' tapi tanggal tayangnya masih di depan belum boleh dibuka.
        abort_unless($article->status === 'published' && $article->published_at && $article->published_at->isPast(), 404);

        $article->load('category', 'author');

        // Pengunjung yang sama tidak menghitung views dua kali dalam satu sesi.
        if (! $request->session()->has('viewed_article_' . $article->getKey())) {
            $request->session()->put('viewed_article_' . $article->getKey(), true);
            Article::query()->whereKey($article->getKey())->increment('views');
            $article->views++;
        }

        return view('public.articles.show', [
            'article' => $article,
            'related' => $article->relatedArticles(),
        ]);
    }
}
