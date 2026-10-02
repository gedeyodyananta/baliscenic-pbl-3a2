<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Destination extends Model
{
    protected $fillable = [
        'slug', 'name', 'region', 'description', 'image_path',
        'map_embed', 'highlights', 'gallery', 'status', 'sort_order', 'meta',
    ];

    protected $casts = [
        'highlights' => 'array',
        'gallery' => 'array',
        'meta' => 'array',
        'sort_order' => 'integer',
    ];
}
