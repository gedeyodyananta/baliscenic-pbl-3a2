<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Destinasi extends Model
{
    protected $table      = 'destinasi';
    protected $primaryKey = 'id_destinasi';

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

    // ── Slug otomatis dari nama ───────────────────────────────────────────────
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

    // ── Harga format Rupiah ───────────────────────────────────────────────────
    public function getHargaFormatAttribute(): string
    {
        return 'Rp ' . number_format($this->harga_tiket, 0, ',', '.');
    }

    // ── Rating rata-rata dari ulasan yang disetujui ───────────────────────────
    public function getRataRatingAttribute(): float
    {
        return round($this->ulasanDisetujui()->avg('rating') ?? 0, 1);
    }

    // ── Scope ─────────────────────────────────────────────────────────────────
    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }

    // ── Relations ─────────────────────────────────────────────────────────────
    public function foto(): HasMany
    {
        return $this->hasMany(FotoDestinasi::class, 'id_destinasi', 'id_destinasi')
                    ->orderBy('urutan');
    }

    public function pemesanan(): HasMany
    {
        return $this->hasMany(Pemesanan::class, 'id_destinasi', 'id_destinasi');
    }

    public function ulasan(): HasMany
    {
        return $this->hasMany(Ulasan::class, 'id_destinasi', 'id_destinasi');
    }

    public function ulasanDisetujui(): HasMany
    {
        return $this->hasMany(Ulasan::class, 'id_destinasi', 'id_destinasi')
                    ->where('status_moderasi', 'disetujui');
    }
}
