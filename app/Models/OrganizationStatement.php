<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrganizationStatement extends Model
{
    use HasFactory;

    protected $fillable = ['type', 'title', 'content', 'icon', 'sort_order', 'is_published'];

    protected $casts = [
        'is_published' => 'boolean'
    ];
}
