<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['nim', 'full_name', 'study_program', 'batch', 'email', 'phone', 'address', 'photo', 'status', 'gender', 'joined_at', 'notes', 'user_id'];

    protected $casts = [
        'joined_at' => 'date'
    ];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PositionAssignment::class);
    }

    public function positions(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Position::class, "position_assignments", "member_id", "position_id")
            ->withPivot(["started_at", "ended_at"]);
    }

    public function dues(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MemberDue::class);
    }

    public function achievements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Achievement::class);
    }

    public function loans(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InventoryLoan::class);
    }

    public function eventAttendances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EventAttendance::class);
    }

    public function getPhotoUrlAttribute(): string
    {
        return $this->photo ? asset("storage/" . $this->photo) : asset("images/member-placeholder.svg");
    }
}
