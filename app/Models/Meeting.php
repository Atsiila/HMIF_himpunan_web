<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Meeting extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['title', 'agenda', 'department_id', 'program_id', 'management_period_id', 'scheduled_at', 'ended_at', 'location', 'online_link', 'status', 'created_by'];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'ended_at' => 'datetime'
    ];

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function program(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function period(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ManagementPeriod::class, "management_period_id");
    }

    public function creator(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function participants(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MeetingParticipant::class);
    }

    public function minutes(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(MeetingMinute::class);
    }

    public function attachments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function getAttendanceCountAttribute(): int
    {
        return $this->participants->whereIn("status", ["attended", "confirmed"])->count();
    }
}
