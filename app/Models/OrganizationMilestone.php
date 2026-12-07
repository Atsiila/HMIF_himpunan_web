<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrganizationMilestone extends Model
{
    use HasFactory;

    protected $fillable = ['year', 'title', 'description', 'image', 'sort_order', 'is_published'];

    protected $casts = [
        'is_published' => 'boolean'
    ];
}
