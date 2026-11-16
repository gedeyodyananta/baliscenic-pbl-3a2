<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table      = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';

    protected $fillable = [
        'id_pemesanan',
        'id_rekening',
        'bukti_transfer',
        'tanggal_upload',
        'status_verifikasi',
        'alasan_tidak_valid',
        'tanggal_verifikasi',
    ];

    protected $casts = [
        'tanggal_upload'     => 'datetime',
        'tanggal_verifikasi' => 'datetime',
    ];

    const STATUS_MENUNGGU   = 'menunggu';
    const STATUS_VALID      = 'valid';
    const STATUS_TIDAK_VALID = 'tidak_valid';

    public function pemesanan(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class, 'id_pemesanan', 'id_pemesanan');
    }

    public function rekening(): BelongsTo
    {
        return $this->belongsTo(RekeningPembayaran::class, 'id_rekening');
    }
}
