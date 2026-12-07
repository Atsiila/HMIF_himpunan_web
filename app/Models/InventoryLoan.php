<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryLoan extends Model
{
    use HasFactory;

    protected $fillable = ['inventory_item_id', 'member_id', 'borrower_name', 'quantity', 'borrowed_at', 'due_at', 'returned_at', 'status', 'purpose', 'condition_note', 'handled_by'];

    protected $casts = [
        'borrowed_at' => 'date',
        'due_at' => 'date',
        'returned_at' => 'date',
        'quantity' => 'integer'
    ];

    public function item(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, "inventory_item_id");
    }

    public function member(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function handler(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "handled_by");
    }

    /** Peminjaman masih aktif tetapi sudah melewati jatuh tempo. */
    public function getIsOverdueAttribute(): bool
    {
        return $this->status === "borrowed"
            && $this->due_at !== null
            && $this->due_at->isBefore(now()->startOfDay());
    }
}
