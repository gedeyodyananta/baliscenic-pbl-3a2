<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pemesanan extends Model
{
    protected $table = 'pemesanan';

    protected $fillable = [
        'kode_booking', 'user_id', 'destinasi_id',
        'nama_pemesan', 'alamat', 'no_telepon', 'email',
        'tanggal_kunjungan', 'jumlah_tiket', 'total_pembayaran',
        'status', 'batas_waktu_pembayaran', 'alasan',
        'dana_dikembalikan', 'tgl_dana_dikembalikan',
    ];

    protected $casts = [
        'tanggal_kunjungan'      => 'date',
        'batas_waktu_pembayaran' => 'datetime',
        'tgl_dana_dikembalikan'  => 'datetime',
        'total_pembayaran'       => 'decimal:2',
        'jumlah_tiket'           => 'integer',
        'dana_dikembalikan'      => 'boolean',
    ];

    // ── Status constants ──────────────────────────────────────────────────────
    const STATUS_MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';
    const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';
    const STATUS_DIBAYAR             = 'dibayar';
    const STATUS_SELESAI             = 'selesai';
    const STATUS_KEDALUWARSA         = 'kedaluwarsa';
    const STATUS_DIBATALKAN          = 'dibatalkan';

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
        // Keys in lang/en/app.php and lang/id/app.php
        $key = match ($status) {
            self::STATUS_MENUNGGU_PEMBAYARAN => 'booking_status_waiting_payment',
            self::STATUS_MENUNGGU_VERIFIKASI => 'booking_status_waiting_verify',
            self::STATUS_DIBAYAR             => 'booking_status_paid',
            self::STATUS_SELESAI             => 'booking_status_completed',
            self::STATUS_KEDALUWARSA         => 'booking_status_expired',
            self::STATUS_DIBATALKAN          => 'booking_status_cancelled',
            default                          => null,
        };

        if ($key && app('translator')->has("app.{$key}")) {
            return __("app.{$key}");
        }

        // Fallback Indonesian labels when translation key not found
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
            self::STATUS_DIBAYAR, self::STATUS_SELESAI => '#065f46',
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
            self::STATUS_DIBAYAR, self::STATUS_SELESAI => '#d1fae5',
            self::STATUS_KEDALUWARSA         => '#f3f4f6',
            self::STATUS_DIBATALKAN          => '#fee2e2',
            default                          => '#f9fafb',
        };
    }

    // ── Helpers ───────────────────────────────────────────────────────────────
    public function isExpired(): bool
    {
        return $this->batas_waktu_pembayaran
            && now()->isAfter($this->batas_waktu_pembayaran)
            && $this->status === self::STATUS_MENUNGGU_PEMBAYARAN;
    }

    public function bolehUlasan(): bool
    {
        if ($this->ulasan !== null) return false;
        if ($this->status === self::STATUS_SELESAI) return true;
        if ($this->status === self::STATUS_DIBAYAR
            && $this->tanggal_kunjungan->lte(now()->startOfDay())) return true;
        return false;
    }

    public function bolehDibatalkanCustomer(): bool
    {
        return $this->status === self::STATUS_MENUNGGU_PEMBAYARAN;
    }

    public static function generateKode(): string
    {
        do {
            $kode = 'BS-' . strtoupper(substr(md5(uniqid()), 0, 8));
        } while (self::where('kode_booking', $kode)->exists());
        return $kode;
    }

    // ── Relations ─────────────────────────────────────────────────────────────
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function destinasi()
    {
        return $this->belongsTo(Destinasi::class, 'destinasi_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'pemesanan_id');
    }

    public function paymentAttempts()
    {
        return $this->hasMany(PaymentAttempt::class, 'pemesanan_id');
    }

    public function hasVerifiedPayment(): bool
    {
        return $this->paymentAttempts()
            ->where('status', 'paid')
            ->whereNotNull('transaction_id')
            ->exists();
    }

    public function ulasan()
    {
        return $this->hasOne(Ulasan::class, 'pemesanan_id');
    }

    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class, 'pemesanan_id');
    }
}
