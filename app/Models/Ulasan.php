<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ulasan extends Model
{
    protected $table      = 'ulasan';
    protected $primaryKey = 'id_ulasan';

    protected $fillable = [
        'id_pemesanan',
        'id_destinasi',
        'rating',
        'komentar',
        'status_moderasi',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    const STATUS_MENUNGGU  = 'menunggu';
    const STATUS_DISETUJUI = 'disetujui';

    public function scopeDisetujui($query)
    {
        return $query->where('status_moderasi', self::STATUS_DISETUJUI);
    }

    public function pemesanan(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class, 'id_pemesanan', 'id_pemesanan');
    }

    public function destinasi(): BelongsTo
    {
        return $this->belongsTo(Destinasi::class, 'id_destinasi', 'id_destinasi');
    }
}
