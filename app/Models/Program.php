<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['code', 'name', 'slug', 'management_period_id', 'department_id', 'division_id', 'pic_member_id', 'description', 'targets', 'budget', 'realization', 'status', 'progress', 'start_date', 'end_date', 'image', 'is_published'];

    protected $casts = [
        'budget' => 'decimal:2',
        'realization' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_published' => 'boolean',
        'progress' => 'integer'
    ];

    public function period(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ManagementPeriod::class, "management_period_id");
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function division(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function pic(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Member::class, "pic_member_id");
    }

    public function documents(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function reports(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProgramReport::class);
    }

    public function events(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function tasks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function budgets(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Budget::class);
    }

    public function outgoingLetters(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OutgoingLetter::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            "planned" => "Direncanakan",
            "running" => "Berjalan",
            "finished" => "Selesai",
            "postponed" => " Ditunda",
            "canceled" => "Dibatalkan",
            default => $this->status,
        };
    }
}
