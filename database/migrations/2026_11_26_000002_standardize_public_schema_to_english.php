<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BOOKING_STATUS_MAP = [
        'menunggu_pembayaran' => 'awaiting_payment',
        'menunggu_verifikasi' => 'awaiting_verification',
        'dibayar' => 'paid',
        'selesai' => 'completed',
        'kedaluwarsa' => 'expired',
        'dibatalkan' => 'cancelled',
    ];

    public function up(): void
    {
        // Skip entirely if the legacy tables don't exist — this database was
        // already created in English schema (e.g. imported from a fresh SQL dump).
        if (! Schema::hasTable('pemesanan')) {
            return;
        }

        $this->assertMappedStatuses('pemesanan', array_keys(self::BOOKING_STATUS_MAP));

        Schema::rename('destinasi', 'destinations');
        Schema::rename('rekening_pembayaran', 'payment_accounts');
        Schema::rename('pemesanan', 'bookings');
        Schema::rename('foto_destinasi', 'destination_photos');
        Schema::rename('pembayaran', 'payments');
        Schema::rename('ulasan', 'reviews');
        Schema::rename('notifikasi', 'user_notifications');

        $this->renameColumns('users', [
            'nama' => 'name',
            'foto_profil' => 'photo',
        ]);
        $this->renameColumns('destinations', [
            'nama_destinasi' => 'name',
            'deskripsi' => 'description',
            'lokasi' => 'location',
            'jenis_wisata_alam' => 'category',
            'informasi_lainnya' => 'additional_information',
            'harga_tiket' => 'ticket_price',
            'is_aktif' => 'is_active',
            'urutan' => 'sort_order',
        ]);
        $this->renameColumns('destination_photos', [
            'destinasi_id' => 'destination_id',
            'path_foto' => 'image_path',
            'urutan' => 'sort_order',
        ]);
        $this->renameColumns('payment_accounts', [
            'jenis' => 'type',
            'nama_bank' => 'bank_name',
            'nomor_rekening' => 'account_number',
            'atas_nama' => 'account_holder',
            'gambar_qris' => 'qr_code_image',
            'is_aktif' => 'is_active',
        ]);

        // MySQL 8.4 strict mode: fix enum default after rename
        Schema::table('payment_accounts', function (Blueprint $table): void {
            $table->enum('type', ['bank', 'qris'])->default('bank')->change();
        });
        $this->renameColumns('bookings', [
            'kode_booking' => 'booking_code',
            'destinasi_id' => 'destination_id',
            'nama_pemesan' => 'customer_name',
            'alamat' => 'address',
            'no_telepon' => 'phone',
            'tanggal_kunjungan' => 'visit_date',
            'jumlah_tiket' => 'ticket_quantity',
            'total_pembayaran' => 'total_amount',
            'batas_waktu_pembayaran' => 'payment_deadline',
            'alasan' => 'reason',
            'dana_dikembalikan' => 'refund_issued',
            'tgl_dana_dikembalikan' => 'refunded_at',
        ]);
        $this->renameColumns('payments', [
            'pemesanan_id' => 'booking_id',
            'rekening_id' => 'payment_account_id',
            'bukti_transfer' => 'transfer_proof',
            'tanggal_upload' => 'uploaded_at',
            'status_verifikasi' => 'verification_status',
            'alasan_tidak_valid' => 'rejection_reason',
            'tanggal_verifikasi' => 'verified_at',
        ]);
        $this->renameColumns('reviews', [
            'pemesanan_id' => 'booking_id',
            'destinasi_id' => 'destination_id',
            'komentar' => 'comment',
            'status_moderasi' => 'status',
        ]);
        $this->renameColumns('user_notifications', [
            'pemesanan_id' => 'booking_id',
            'judul' => 'title',
            'pesan' => 'message',
            'sudah_dibaca' => 'is_read',
        ]);
        $this->renameColumns('payment_attempts', [
            'pemesanan_id' => 'booking_id',
        ]);

        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('status', 30)->default('awaiting_payment')->change();
        });

        foreach (self::BOOKING_STATUS_MAP as $legacy => $english) {
            DB::table('bookings')->where('status', $legacy)->update(['status' => $english]);
        }

        Schema::table('payment_attempts', function (Blueprint $table): void {
            $table->renameIndex(
                'payment_attempts_pemesanan_id_status_index',
                'payment_attempts_booking_id_status_index'
            );
        });
    }

    public function down(): void
    {
        $this->assertMappedStatuses('bookings', array_values(self::BOOKING_STATUS_MAP));

        foreach (self::BOOKING_STATUS_MAP as $legacy => $english) {
            DB::table('bookings')->where('status', $english)->update(['status' => $legacy]);
        }

        Schema::table('bookings', function (Blueprint $table): void {
            $table->enum('status', array_keys(self::BOOKING_STATUS_MAP))
                ->default('menunggu_pembayaran')
                ->change();
        });

        Schema::table('payment_attempts', function (Blueprint $table): void {
            $table->renameIndex(
                'payment_attempts_booking_id_status_index',
                'payment_attempts_pemesanan_id_status_index'
            );
        });

        $this->renameColumns('payment_attempts', ['booking_id' => 'pemesanan_id']);
        $this->renameColumns('user_notifications', [
            'booking_id' => 'pemesanan_id',
            'title' => 'judul',
            'message' => 'pesan',
            'is_read' => 'sudah_dibaca',
        ]);
        $this->renameColumns('reviews', [
            'booking_id' => 'pemesanan_id',
            'destination_id' => 'destinasi_id',
            'comment' => 'komentar',
            'status' => 'status_moderasi',
        ]);
        $this->renameColumns('payments', [
            'booking_id' => 'pemesanan_id',
            'payment_account_id' => 'rekening_id',
            'transfer_proof' => 'bukti_transfer',
            'uploaded_at' => 'tanggal_upload',
            'verification_status' => 'status_verifikasi',
            'rejection_reason' => 'alasan_tidak_valid',
            'verified_at' => 'tanggal_verifikasi',
        ]);
        $this->renameColumns('bookings', [
            'booking_code' => 'kode_booking',
            'destination_id' => 'destinasi_id',
            'customer_name' => 'nama_pemesan',
            'address' => 'alamat',
            'phone' => 'no_telepon',
            'visit_date' => 'tanggal_kunjungan',
            'ticket_quantity' => 'jumlah_tiket',
            'total_amount' => 'total_pembayaran',
            'payment_deadline' => 'batas_waktu_pembayaran',
            'reason' => 'alasan',
            'refund_issued' => 'dana_dikembalikan',
            'refunded_at' => 'tgl_dana_dikembalikan',
        ]);
        $this->renameColumns('payment_accounts', [
            'type' => 'jenis',
            'bank_name' => 'nama_bank',
            'account_number' => 'nomor_rekening',
            'account_holder' => 'atas_nama',
            'qr_code_image' => 'gambar_qris',
            'is_active' => 'is_aktif',
        ]);
        $this->renameColumns('destination_photos', [
            'destination_id' => 'destinasi_id',
            'image_path' => 'path_foto',
            'sort_order' => 'urutan',
        ]);
        $this->renameColumns('destinations', [
            'name' => 'nama_destinasi',
            'description' => 'deskripsi',
            'location' => 'lokasi',
            'category' => 'jenis_wisata_alam',
            'additional_information' => 'informasi_lainnya',
            'ticket_price' => 'harga_tiket',
            'is_active' => 'is_aktif',
            'sort_order' => 'urutan',
        ]);
        $this->renameColumns('users', [
            'name' => 'nama',
            'photo' => 'foto_profil',
        ]);

        Schema::rename('user_notifications', 'notifikasi');
        Schema::rename('reviews', 'ulasan');
        Schema::rename('payments', 'pembayaran');
        Schema::rename('destination_photos', 'foto_destinasi');
        Schema::rename('bookings', 'pemesanan');
        Schema::rename('payment_accounts', 'rekening_pembayaran');
        Schema::rename('destinations', 'destinasi');
    }

    private function renameColumns(string $tableName, array $columns): void
    {
        Schema::table($tableName, function (Blueprint $table) use ($columns): void {
            foreach ($columns as $from => $to) {
                $table->renameColumn($from, $to);
            }
        });
    }

    private function assertMappedStatuses(string $table, array $allowedStatuses): void
    {
        $unknownStatusExists = DB::table($table)
            ->whereNotIn('status', $allowedStatuses)
            ->exists();

        if ($unknownStatusExists) {
            throw new \RuntimeException("Cannot migrate {$table}: an unmapped status value exists.");
        }
    }
};
