<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Destinasi extends Model
{
    protected $table = 'destinasi';

    protected $fillable = [
        'nama_destinasi',
        'deskripsi',
        'lokasi',
        'jenis_wisata_alam',
        'informasi_lainnya',
        'harga_tiket',
        'slug',
        'is_aktif',
        'urutan',
    ];

    protected $casts = [
        'harga_tiket' => 'decimal:2',
        'is_aktif'    => 'boolean',
        'urutan'      => 'integer',
    ];

    // ── Helpers ───────────────────────────────────────────────────────────────
    public static function buatSlug(string $nama): string
    {
        $base = Str::slug($nama);
        $slug = $base;
        $i    = 1;
        while (self::where('slug', $slug)->exists()) {
            $slug = "$base-$i";
            $i++;
        }
        return $slug;
    }

    public function getHargaFormatAttribute(): string
    {
        return 'Rp ' . number_format($this->harga_tiket, 0, ',', '.');
    }

    public function getRataRatingAttribute(): float
    {
        return round($this->ulasanDisetujui()->avg('rating') ?? 0, 1);
    }

    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }

    // ── Relations ─────────────────────────────────────────────────────────────
    public function foto()
    {
        return $this->hasMany(FotoDestinasi::class, 'destinasi_id')->orderBy('urutan');
    }

    public function pemesanan()
    {
        return $this->hasMany(Pemesanan::class, 'destinasi_id');
    }

    public function ulasan()
    {
        return $this->hasMany(Ulasan::class, 'destinasi_id');
    }

    public function ulasanDisetujui()
    {
        return $this->hasMany(Ulasan::class, 'destinasi_id')
                    ->where('status_moderasi', 'disetujui');
    }
}
