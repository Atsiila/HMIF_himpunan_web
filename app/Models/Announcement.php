<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['title', 'content', 'priority', 'audience', 'department_id', 'division_id', 'batch', 'attachment', 'published_at', 'expires_at', 'created_by'];

    protected $casts = [
        'published_at' => 'datetime',
        'expires_at' => 'datetime'
    ];

    public function reader(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function reads(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    public function isReadBy(\Illuminate\Database\Eloquent\Model $user): bool
    {
        return $this->reads->contains("user_id", $user->getKey());
    }
}
