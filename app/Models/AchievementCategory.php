<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AchievementCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'color', 'sort_order'];

    /** Prestasi menyimpan slug kategori pada kolom `category`, bukan foreign key numeric. */
    public function achievements(): HasMany
    {
        return $this->hasMany(Achievement::class, 'category', 'slug');
    }

    /** @return array<string, string> slug => nama, untuk select, filter, dan label publik */
    public static function options(): array
    {
        return static::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name', 'slug')
            ->all();
    }
}
