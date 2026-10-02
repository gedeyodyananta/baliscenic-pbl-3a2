<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

class GalleryImage extends Model
{
    protected $fillable = [
        'title', 'path', 'category', 'is_featured', 'sort_order',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::deleting(function (GalleryImage $image) {
            $fullPath = public_path($image->path);
            if ($image->path && is_file($fullPath)) {
                File::delete($fullPath);
            }
        });
    }

    public function url(): string
    {
        return asset($this->path);
    }
}
