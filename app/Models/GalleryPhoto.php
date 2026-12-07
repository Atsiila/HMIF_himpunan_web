<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GalleryPhoto extends Model
{
    use HasFactory;

    protected $fillable = ['gallery_album_id', 'image_path', 'caption', 'sort_order'];

    protected $casts = [
        'sort_order' => 'integer'
    ];

    public function album(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, "gallery_album_id");
    }

    public function getUrlAttribute(): string
    {
        return $this->image_path ? asset("storage/" . $this->image_path) : asset("images/content-placeholder.svg");
    }
}
