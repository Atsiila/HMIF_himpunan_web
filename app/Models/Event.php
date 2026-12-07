<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['program_id', 'department_id', 'management_period_id', 'title', 'slug', 'description', 'location', 'start_at', 'end_at', 'capacity', 'status', 'cover', 'registration_open', 'registration_deadline', 'qr_secret', 'is_published', 'created_by'];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'registration_deadline' => 'datetime',
        'registration_open' => 'boolean',
        'is_published' => 'boolean'
    ];

    public function program(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function registrations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function attendances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EventAttendance::class);
    }

    public function albums(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GalleryAlbum::class);
    }

    public function tasks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function scopeUpcoming($query)
    {
        return $query->where("start_at", ">=", now())->whereIn("status", ["upcoming", "ongoing"]);
    }

    public function getCoverUrlAttribute(): string
    {
        return $this->cover ? asset("storage/" . $this->cover) : asset("images/content-placeholder.svg");
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            "upcoming" => "Akan Datang",
            "ongoing" => "Berlangsung",
            "finished" => "Selesai",
            "canceled" => "Dibatalkan",
            default => $this->status,
        };
    }
}
