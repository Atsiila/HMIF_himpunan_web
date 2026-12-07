<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinanceTransaction extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Tabel finance_transactions tidak punya kolom metode pembayaran, sementara transaksi
     * iuran (member_dues) punya. Metode pembayaran transaksi disimpan di dalam `description`
     * sebagai penanda `[metode:transfer]` sehingga tidak perlu menambah kolom.
     */
    public const METHODS = [
        'tunai' => 'Tunai',
        'transfer' => 'Transfer',
        'qris' => 'QRIS',
        'other' => 'Lainnya',
    ];

    protected $fillable = ['code', 'management_period_id', 'type', 'finance_category_id', 'program_id', 'department_id', 'transaction_date', 'amount', 'description', 'evidence_path', 'status', 'submitted_by', 'approved_by', 'approved_at', 'rejected_reason'];

    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_date' => 'date',
        'approved_at' => 'datetime',
        'management_period_id' => 'integer'
    ];

    public function period(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ManagementPeriod::class, "management_period_id");
    }

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class, "finance_category_id");
    }

    public function program(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function approver(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "approved_by");
    }

    public function submitter(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "submitted_by");
    }

    /** Transaksi pengeluaran bisa ditautkan ke beberapa pos anggaran lewat realisasi. */
    public function realizations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BudgetRealization::class, "transaction_id");
    }

    public function scopeApproved($query)
    {
        return $query->where("status", "approved");
    }

    public function scopeIncome($query)
    {
        return $query->where("type", "income");
    }

    public function scopeExpense($query)
    {
        return $query->where("type", "expense");
    }

    /** Transaksi yang sudah disetujui bersifat final; koreksi harus dibuat sebagai transaksi baru. */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isEditable(): bool
    {
        return ! $this->isApproved();
    }

    // ---------------- Metode pembayaran (tersimpan di dalam description) ----------------

    public function getPaymentMethodAttribute(): ?string
    {
        if (preg_match('/\[metode:([a-z_]+)\]/i', (string) $this->description, $matches)) {
            return strtolower($matches[1]);
        }

        return null;
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return self::METHODS[$this->payment_method] ?? '-';
    }

    /** Uraian bersih tanpa penanda metode. */
    public function getUraianAttribute(): string
    {
        return trim(preg_replace('/\s*\[metode:[a-z_]+\]/i', '', (string) $this->description) ?? '');
    }

    public function setPaymentMethodAttribute(?string $value): void
    {
        $clean = trim(preg_replace('/\s*\[metode:[a-z_]+\]/i', '', (string) $this->description) ?? '');
        $value = $value ? strtolower($value) : null;

        $this->attributes['description'] = $value
            ? trim($clean . ' [metode:' . $value . ']')
            : $clean;
    }

    /** Bukti transaksi disimpan di disk private dan hanya dibuka lewat controller. */
    public function hasEvidence(): bool
    {
        return (bool) $this->evidence_path;
    }
}
