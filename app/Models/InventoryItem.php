<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['code', 'name', 'category', 'quantity', 'unit', 'condition', 'location', 'image', 'acquired_at', 'department_id'];

    protected $casts = [
        'quantity' => 'integer',
        'acquired_at' => 'date'
    ];

    public function loans(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InventoryLoan::class, "inventory_item_id");
    }

    public function activeLoans(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->loans()->whereIn("status", ["borrowed", "overdue"]);
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function getBorrowedQuantityAttribute(): int
    {
        return (int) $this->loans()->where("status", "borrowed")->sum("quantity");
    }
}
