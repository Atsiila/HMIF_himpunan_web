<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['management_period_id', 'name', 'code', 'slug', 'description', 'logo', 'head_member_id', 'sort_order', 'is_published'];

    protected $casts = [
        'is_published' => 'boolean',
        'sort_order' => 'integer'
    ];

    public function period(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ManagementPeriod::class, "management_period_id");
    }

    public function head(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Member::class, "head_member_id");
    }

    public function divisions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Division::class);
    }

    public function positions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Position::class);
    }

    public function programs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Program::class);
    }

    public function events(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Event::class);
    }

    /** Anggota = member yang menempati jabatan di departemen ini (langsung atau lewat divisi). */
    public function memberIds(): \Illuminate\Support\Collection
    {
        return PositionAssignment::query()
            ->whereHas("position", function ($q) {
                $q->where("department_id", $this->getKey())
                    ->orWhereIn("division_id", $this->divisions()->select("id"));
            })
            ->distinct()
            ->pluck("member_id");
    }

    public function members(): \Illuminate\Database\Eloquent\Builder
    {
        return Member::query()->whereIn("id", $this->memberIds());
    }

    public function assignments(): \Illuminate\Database\Eloquent\Builder
    {
        return PositionAssignment::query()->whereHas("position", function ($q) {
            $q->where("department_id", $this->getKey());
        });
    }
}
