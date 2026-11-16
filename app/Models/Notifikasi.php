<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    protected $table      = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';

    protected $fillable = [
        'id_user',
        'id_pemesanan',
        'judul',
        'pesan',
        'sudah_dibaca',
    ];

    protected $casts = [
        'sudah_dibaca' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function pemesanan(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class, 'id_pemesanan', 'id_pemesanan');
    }

    public function scopeBelumDibaca($query)
    {
        return $query->where('sudah_dibaca', false);
    }

    /** Kirim notifikasi ke user */
    public static function kirim(int $idUser, string $judul, string $pesan, ?int $idPemesanan = null): self
    {
        return self::create([
            'id_user'      => $idUser,
            'id_pemesanan' => $idPemesanan,
            'judul'        => $judul,
            'pesan'        => $pesan,
            'sudah_dibaca' => false,
        ]);
    }
}
