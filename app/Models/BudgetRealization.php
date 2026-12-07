<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BudgetRealization extends Model
{
    use HasFactory;

    protected $fillable = ['budget_id', 'transaction_id', 'amount', 'realized_at', 'note'];

    protected $casts = [
        'amount' => 'decimal:2',
        'realized_at' => 'date'
    ];

    public function budget(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function transaction(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(FinanceTransaction::class, "transaction_id");
    }
}
