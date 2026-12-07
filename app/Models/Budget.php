<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Budget extends Model
{
    use HasFactory;

    protected $fillable = ['management_period_id', 'program_id', 'department_id', 'name', 'amount', 'allocated_at', 'notes'];

    protected $casts = [
        'amount' => 'decimal:2',
        'allocated_at' => 'date',
        'management_period_id' => 'integer'
    ];

    public function period(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ManagementPeriod::class, "management_period_id");
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function program(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function realizations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BudgetRealization::class);
    }

    public function getRealizedAttribute(): float
    {
        return (float) $this->realizations()->sum("amount");
    }

    public function getRemainingAttribute(): float
    {
        return (float) $this->amount - $this->realized;
    }

    /** Rasio realisasi terhadap anggaran dalam persen, dibatasi 0..100 supaya grafik tidak meledak. */
    public function getUsagePercentAttribute(): float
    {
        if ((float) $this->amount <= 0) {
            return 0.0;
        }

        return round(min(100, max(0, ($this->realized / (float) $this->amount) * 100)), 1);
    }
}
