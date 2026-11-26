<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DestinationPhoto extends Model
{
    protected $fillable = ['destination_id', 'image_path', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];

    public function getUrlAttribute(): string
    {
        if (str_starts_with($this->image_path, 'images/')) {
            return asset($this->image_path);
        }

        return asset('storage/' . $this->image_path);
    }

    public function destination()
    {
        return $this->belongsTo(Destination::class);
    }
}
