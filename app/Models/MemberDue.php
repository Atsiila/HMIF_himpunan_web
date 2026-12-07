<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberDue extends Model
{
    use HasFactory;

    protected $fillable = ['member_id', 'management_period_id', 'due_for', 'amount', 'paid_amount', 'status', 'method', 'paid_at', 'proof_path', 'verified_by'];

    protected $casts = [
        'due_for' => 'date',
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'paid_at' => 'date',
        'management_period_id' => 'integer'
    ];

    public function member(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function period(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ManagementPeriod::class, "management_period_id");
    }

    public function verifier(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "verified_by");
    }

    public function scopeUnpaid($query)
    {
        return $query->whereIn("status", ["unpaid", "partial"]);
    }

    public function getRemainingAttribute(): float
    {
        return max(0, (float) $this->amount - (float) $this->paid_amount);
    }

    /** Status diturunkan dari jumlah yang dibayar supaya tidak pernah ambigu. */
    public function syncStatusFromPayments(): void
    {
        $paid = (float) $this->paid_amount;
        $total = (float) $this->amount;

        $this->status = match (true) {
            $paid <= 0 => 'unpaid',
            $paid + 0.005 < $total => 'partial',
            default => 'paid',
        };
    }
}
