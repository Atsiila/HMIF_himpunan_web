<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PositionTier extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'is_core',
        'is_single_holder',
        'sort_order',
    ];

    protected $casts = [
        'is_core' => 'boolean',
        'is_single_holder' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class, 'tier', 'slug');
    }

    /** @return array<string, string> slug => nama */
    public static function options(): array
    {
        return static::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name', 'slug')
            ->all();
    }

    /** @return list<string> */
    public static function coreSlugs(): array
    {
        return static::query()
            ->where('is_core', true)
            ->orderBy('sort_order')
            ->pluck('slug')
            ->all();
    }

    /** @return list<string> */
    public static function singleHolderSlugs(): array
    {
        return static::query()
            ->where('is_single_holder', true)
            ->pluck('slug')
            ->all();
    }
}
