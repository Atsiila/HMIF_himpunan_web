<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Partnership extends Model
{
    use HasFactory, SoftDeletes;

    public const CATEGORIES = [
        'industri' => 'Industri & Perusahaan',
        'kampus' => 'Institusi & Kampus',
        'komunitas' => 'Komunitas & Organisasi',
        'media_partner' => 'Media Partner',
        'sponsor' => 'Sponsor',
        'pemerintah' => 'Pemerintah & Lembaga',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'name',
        'category',
        'description',
        'logo',
        'website_url',
        'sort_order',
        'is_published',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_published' => 'boolean',
    ];

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('storage/' . $this->logo) : null;
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $letters = collect($words)->filter()->take(2)->map(fn (string $w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

        return $letters !== '' ? $letters : 'KR';
    }
}
