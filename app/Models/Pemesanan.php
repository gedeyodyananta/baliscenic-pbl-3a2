<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pemesanan extends Model
{
    protected $table      = 'pemesanan';
    protected $primaryKey = 'id_pemesanan';

    protected $fillable = [
        'kode_booking',
        'id_user',
        'id_destinasi',
        'nama_pemesan',
        'alamat',
        'no_telepon',
        'email',
        'tanggal_kunjungan',
        'jumlah_tiket',
        'total_pembayaran',
        'status',
        'batas_waktu_pembayaran',
        'alasan',
        'dana_dikembalikan',
        'tgl_dana_dikembalikan',
    ];

    protected $casts = [
        'tanggal_kunjungan'     => 'date',
        'batas_waktu_pembayaran'=> 'datetime',
        'tgl_dana_dikembalikan' => 'datetime',
        'total_pembayaran'      => 'decimal:2',
        'jumlah_tiket'          => 'integer',
        'dana_dikembalikan'     => 'boolean',
    ];

    // ── Status constants (6 nilai sesuai ERD) ────────────────────────────────
    const STATUS_MENUNGGU_PEMBAYARAN  = 'menunggu_pembayaran';
    const STATUS_MENUNGGU_VERIFIKASI  = 'menunggu_verifikasi';
    const STATUS_DIBAYAR              = 'dibayar';
    const STATUS_SELESAI              = 'selesai';
    const STATUS_KEDALUWARSA          = 'kedaluwarsa';
    const STATUS_DIBATALKAN           = 'dibatalkan';

    public static function allStatuses(): array
    {
        return [
            self::STATUS_MENUNGGU_PEMBAYARAN,
            self::STATUS_MENUNGGU_VERIFIKASI,
            self::STATUS_DIBAYAR,
            self::STATUS_SELESAI,
            self::STATUS_KEDALUWARSA,
            self::STATUS_DIBATALKAN,
        ];
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_MENUNGGU_PEMBAYARAN => 'Menunggu Pembayaran',
            self::STATUS_MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi',
            self::STATUS_DIBAYAR             => 'Dibayar',
            self::STATUS_SELESAI             => 'Selesai',
            self::STATUS_KEDALUWARSA         => 'Kedaluwarsa',
            self::STATUS_DIBATALKAN          => 'Dibatalkan',
            default                          => ucfirst($status),
        };
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            self::STATUS_MENUNGGU_PEMBAYARAN => '#92400e',
            self::STATUS_MENUNGGU_VERIFIKASI => '#1d4ed8',
            self::STATUS_DIBAYAR             => '#065f46',
            self::STATUS_SELESAI             => '#065f46',
            self::STATUS_KEDALUWARSA         => '#6b7280',
            self::STATUS_DIBATALKAN          => '#991b1b',
            default                          => '#374151',
        };
    }

    public static function statusBg(string $status): string
    {
        return match ($status) {
            self::STATUS_MENUNGGU_PEMBAYARAN => '#fef3cd',
            self::STATUS_MENUNGGU_VERIFIKASI => '#dbeafe',
            self::STATUS_DIBAYAR             => '#d1fae5',
            self::STATUS_SELESAI             => '#d1fae5',
            self::STATUS_KEDALUWARSA         => '#f3f4f6',
            self::STATUS_DIBATALKAN          => '#fee2e2',
            default                          => '#f9fafb',
        };
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** Apakah batas waktu pembayaran sudah habis */
    public function isExpired(): bool
    {
        return $this->batas_waktu_pembayaran
            && now()->isAfter($this->batas_waktu_pembayaran)
            && $this->status === self::STATUS_MENUNGGU_PEMBAYARAN;
    }

    /**
     * Apakah boleh memberi ulasan:
     * - Status dibayar DAN tanggal kunjungan sudah tiba/terlewat, ATAU
     * - Status selesai
     * dan belum punya ulasan
     */
    public function bolehUlasan(): bool
    {
        if ($this->ulasan !== null) {
            return false;
        }
        if ($this->status === self::STATUS_SELESAI) {
            return true;
        }
        if ($this->status === self::STATUS_DIBAYAR
            && $this->tanggal_kunjungan->lte(now()->startOfDay())) {
            return true;
        }
        return false;
    }

    /** Customer hanya boleh batalkan saat menunggu_pembayaran */
    public function bolehDibatalkanCustomer(): bool
    {
        return $this->status === self::STATUS_MENUNGGU_PEMBAYARAN;
    }

    // ── Generate kode booking unik (format BS-XXXXXXXX) ──────────────────────
    public static function generateKode(): string
    {
        do {
            $kode = 'BS-' . strtoupper(substr(md5(uniqid()), 0, 8));
        } while (self::where('kode_booking', $kode)->exists());

        return $kode;
    }

    // ── Relations ─────────────────────────────────────────────────────────────
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function destinasi(): BelongsTo
    {
        return $this->belongsTo(Destinasi::class, 'id_destinasi', 'id_destinasi');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_pemesanan', 'id_pemesanan');
    }

    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class, 'id_pemesanan', 'id_pemesanan');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'id_pemesanan', 'id_pemesanan');
    }
}
