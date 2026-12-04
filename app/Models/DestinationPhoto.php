<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class DestinationPhoto extends Model
{
    protected $fillable = ['destination_id', 'image_path', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];

    public function fileExists(): bool
    {
        return str_starts_with($this->image_path, 'images/')
            ? is_file(public_path($this->image_path))
            : Storage::disk('public')->exists($this->image_path);
    }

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
