<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'category', 'file_path', 'mime_type', 'size', 'management_period_id', 'department_id', 'is_public', 'uploaded_by'];

    protected $casts = [
        'size' => 'integer',
        'is_public' => 'boolean',
        'management_period_id' => 'integer'
    ];

    public function uploader(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, "uploaded_by");
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function period(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ManagementPeriod::class, "management_period_id");
    }
}
