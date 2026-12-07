<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgramDocument extends Model
{
    use HasFactory;

    protected $fillable = ['program_id', 'name', 'file_path', 'mime_type', 'size', 'uploaded_by'];

    protected $casts = [
        'size' => 'integer'
    ];

    public function program(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
