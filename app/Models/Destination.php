<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Destination extends Model
{
    protected $fillable = [
        'slug', 'name', 'region', 'description', 'image_path',
        'map_embed', 'highlights', 'gallery', 'status', 'sort_order', 'meta',
        'nature_type', 'regency', 'zone', 'open_time', 'close_time',
        'daily_quota', 'booked_today', 'notes',
    ];

    protected $casts = [
        'highlights'   => 'array',
        'gallery'      => 'array',
        'meta'         => 'array',
        'sort_order'   => 'integer',
        'daily_quota'  => 'integer',
        'booked_today' => 'integer',
    ];
}
