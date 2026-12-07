<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ManagementPeriod extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'code', 'year_start', 'year_end', 'start_date', 'end_date', 'status', 'description', 'show_in_archive'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'show_in_archive' => 'boolean'
    ];

    public function departments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function divisions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Division::class);
    }

    public function positions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Position::class);
    }

    public function assignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PositionAssignment::class);
    }

    public function programs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Program::class);
    }

    public function transactions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FinanceTransaction::class);
    }

    public static function current(): ?self
    {
        return static::where('status', 'active')->orderByDesc('year_start')->first();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
