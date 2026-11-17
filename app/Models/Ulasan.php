<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ulasan extends Model
{
    protected $table = 'ulasan';

    protected $fillable = [
        'pemesanan_id', 'destinasi_id', 'rating', 'komentar', 'status_moderasi',
    ];

    protected $casts = ['rating' => 'integer'];

    const STATUS_MENUNGGU  = 'menunggu';
    const STATUS_DISETUJUI = 'disetujui';

    public function scopeDisetujui($query)
    {
        return $query->where('status_moderasi', self::STATUS_DISETUJUI);
    }

    public function pemesanan()
    {
        return $this->belongsTo(Pemesanan::class, 'pemesanan_id');
    }

    public function destinasi()
    {
        return $this->belongsTo(Destinasi::class, 'destinasi_id');
    }
}
