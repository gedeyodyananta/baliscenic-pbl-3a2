<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    protected $fillable = [
        'user_id', 'pemesanan_id', 'judul', 'pesan', 'sudah_dibaca',
    ];

    protected $casts = ['sudah_dibaca' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pemesanan()
    {
        return $this->belongsTo(Pemesanan::class, 'pemesanan_id');
    }

    public function scopeBelumDibaca($query)
    {
        return $query->where('sudah_dibaca', false);
    }

    public static function kirim(int $userId, string $judul, string $pesan, ?int $pemesananId = null): self
    {
        return self::create([
            'user_id'       => $userId,
            'pemesanan_id'  => $pemesananId,
            'judul'         => $judul,
            'pesan'         => $pesan,
            'sudah_dibaca'  => false,
        ]);
    }
}
