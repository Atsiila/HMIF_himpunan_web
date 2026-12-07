<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class IncomingLetter extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['letter_number', 'reference_number', 'letter_category_id', 'sender', 'letter_date', 'received_date', 'subject', 'description', 'file_path', 'status', 'created_by'];

    protected $casts = [
        'letter_date' => 'date',
        'received_date' => 'date'
    ];

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LetterCategory::class, "letter_category_id");
    }

    public function creator(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function dispositions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Disposition::class, "incoming_letter_id");
    }
}
