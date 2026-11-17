<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FotoDestinasi extends Model
{
    protected $table = 'foto_destinasi';

    protected $fillable = ['destinasi_id', 'path_foto', 'urutan'];

    protected $casts = ['urutan' => 'integer'];

    /**
     * URL foto — support path dari public/images/ maupun storage/
     * Kalau path_foto dimulai "images/" → pakai asset() langsung
     * Kalau path_foto lainnya → pakai Storage::url()
     */
    public function getUrlAttribute(): string
    {
        if (str_starts_with($this->path_foto, 'images/')) {
            return asset($this->path_foto);
        }
        return asset('storage/' . $this->path_foto);
    }

    public function destinasi()
    {
        return $this->belongsTo(Destinasi::class, 'destinasi_id');
    }
}
