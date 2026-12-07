<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Aspiration extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'email', 'is_anonymous', 'category', 'title', 'content', 'department_id', 'status', 'member_id', 'ip_address'];

    protected $casts = [
        'is_anonymous' => 'boolean'
    ];

    public function responses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AspirationResponse::class);
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function member(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->is_anonymous ? "Anonim" : ($this->name ?: "Anonim");
    }
}
