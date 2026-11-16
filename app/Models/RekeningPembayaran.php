<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RekeningPembayaran extends Model
{
    protected $table = 'rekening_pembayaran';

    protected $fillable = [
        'jenis',
        'nama_bank',
        'nomor_rekening',
        'atas_nama',
        'gambar_qris',
        'is_aktif',
    ];

    protected $casts = [
        'is_aktif' => 'boolean',
    ];

    public function getDisplayNameAttribute(): string
    {
        if ($this->jenis === 'qris') {
            return 'QRIS';
        }
        return ($this->nama_bank ?? '') . ' — ' . ($this->nomor_rekening ?? '') . ' a/n ' . ($this->atas_nama ?? '');
    }

    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_rekening');
    }
}
