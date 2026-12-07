<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UploadMedium extends Model
{
    use HasFactory;

    protected $fillable = ['uuid', 'collection', 'file_path', 'original_name', 'mime_type', 'size', 'uploaded_by', 'is_used'];

    protected $casts = [
        'size' => 'integer',
        'is_used' => 'boolean'
    ];
}
