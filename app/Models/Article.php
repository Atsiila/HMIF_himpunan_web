<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['title', 'slug', 'excerpt', 'content', 'cover', 'article_category_id', 'author_id', 'type', 'status', 'published_at', 'views', 'is_featured'];

    protected $casts = [
        'published_at' => 'datetime',
        'views' => 'integer',
        'is_featured' => 'boolean'
    ];

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, "article_category_id");
    }

    public function author(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "author_id");
    }

    public function scopePublished($query)
    {
        return $query->where("status", "published")->whereNotNull("published_at")->where("published_at", "<=", now());
    }

    public function relatedArticles(): \Illuminate\Database\Eloquent\Collection
    {
        return static::published()
            ->where("article_category_id", $this->article_category_id)
            ->whereKeyNot($this->getKey())
            ->latest("published_at")
            ->limit(3)
            ->get();
    }

    public function getCoverUrlAttribute(): string
    {
        return $this->cover ? asset("storage/" . $this->cover) : asset("images/content-placeholder.svg");
    }
}
