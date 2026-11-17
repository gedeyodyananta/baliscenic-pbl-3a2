<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $fillable = [
        'pemesanan_id', 'rekening_id', 'bukti_transfer',
        'tanggal_upload', 'status_verifikasi', 'alasan_tidak_valid', 'tanggal_verifikasi',
    ];

    protected $casts = [
        'tanggal_upload'     => 'datetime',
        'tanggal_verifikasi' => 'datetime',
    ];

    const STATUS_MENUNGGU    = 'menunggu';
    const STATUS_VALID       = 'valid';
    const STATUS_TIDAK_VALID = 'tidak_valid';

    public function pemesanan()
    {
        return $this->belongsTo(Pemesanan::class, 'pemesanan_id');
    }

    public function rekening()
    {
        return $this->belongsTo(RekeningPembayaran::class, 'rekening_id');
    }
}
