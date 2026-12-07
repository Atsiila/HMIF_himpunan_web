<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GalleryAlbum extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['title', 'slug', 'description', 'category', 'event_id', 'cover', 'is_published', 'created_by'];

    protected $casts = [
        'is_published' => 'boolean'
    ];

    public function event(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function photos(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GalleryPhoto::class);
    }

    public function getCoverUrlAttribute(): string
    {
        return $this->cover ? asset("storage/" . $this->cover) : asset("images/content-placeholder.svg");
    }
}
