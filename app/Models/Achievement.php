<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Achievement extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['title', 'description', 'organizer', 'level', 'category', 'achieved_at', 'member_id', 'department_id', 'image', 'is_published'];

    protected $casts = [
        'achieved_at' => 'date',
        'is_published' => 'boolean'
    ];

    public function member(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function getImageUrlAttribute(): string
    {
        return $this->image ? asset("storage/" . $this->image) : asset("images/content-placeholder.svg");
    }
}
