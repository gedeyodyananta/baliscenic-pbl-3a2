<?php

namespace Tests\Feature;

use App\Models\Booking;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EnglishNamingStandardizationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_legacy_tables_are_renamed_without_losing_the_existing_payment_attempt_table(): void
    {
        foreach ([
            'destinations',
            'destination_photos',
            'bookings',
            'payments',
            'payment_accounts',
            'reviews',
            'user_notifications',
            'payment_attempts',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected {$table} table.");
        }

        foreach ([
            'destinasi',
            'pemesanan',
            'ulasan',
            'foto_destinasi',
            'notifikasi',
            'pembayaran',
            'rekening_pembayaran',
        ] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Legacy table {$table} should be renamed.");
        }
    }

    public function test_english_foreign_keys_and_unique_booking_contracts_are_preserved(): void
    {
        $this->assertTrue(Schema::hasColumn('users', 'name'));
        $this->assertTrue(Schema::hasColumn('users', 'photo'));
        $this->assertTrue(Schema::hasColumn('bookings', 'booking_code'));
        $this->assertTrue(Schema::hasColumn('bookings', 'destination_id'));
        $this->assertTrue(Schema::hasColumn('reviews', 'booking_id'));
        $this->assertTrue(Schema::hasColumn('payment_attempts', 'booking_id'));

        $this->assertTrue(Schema::hasIndex('bookings', ['booking_code'], 'unique'));
        $this->assertTrue(Schema::hasIndex('reviews', ['booking_id'], 'unique'));
        $this->assertTrue(Schema::hasIndex('payment_attempts', ['order_id'], 'unique'));
        $this->assertTrue(Schema::hasIndex('payment_attempts', ['booking_id', 'status']));
    }

    public function test_english_route_names_keep_public_booking_and_midtrans_urls(): void
    {
        $this->assertSame(
            '/pesan/BS-TEST1234',
            route('bookings.show', ['code' => 'BS-TEST1234'], false)
        );
        $this->assertSame('/midtrans/notification', route('midtrans.notification', [], false));
        $this->assertTrue(Route::has('bookings.payment.token'));
    }

    public function test_schema_renaming_preserves_records_ids_relationships_and_booking_statuses(): void
    {
        $migration = require database_path('migrations/2026_11_26_000002_standardize_public_schema_to_english.php');
        Schema::disableForeignKeyConstraints();
        $migration->down();
        Schema::enableForeignKeyConstraints();

        $now = now()->toDateTimeString();
        $userId = DB::table('users')->insertGetId([
            'nama' => 'Migration Customer',
            'email' => 'migration@example.com',
            'password' => 'password',
            'role' => 'customer',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $destinationId = DB::table('destinasi')->insertGetId([
            'nama_destinasi' => 'Migration Destination',
            'deskripsi' => 'Description',
            'lokasi' => 'Bali',
            'jenis_wisata_alam' => 'Nature',
            'informasi_lainnya' => null,
            'harga_tiket' => 10000,
            'slug' => 'migration-destination',
            'is_aktif' => true,
            'urutan' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $photoId = DB::table('foto_destinasi')->insertGetId([
            'destinasi_id' => $destinationId,
            'path_foto' => 'migration/photo.jpg',
            'urutan' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $legacyStatuses = [
            'menunggu_pembayaran' => 'awaiting_payment',
            'menunggu_verifikasi' => 'awaiting_verification',
            'dibayar' => 'paid',
            'selesai' => 'completed',
            'kedaluwarsa' => 'expired',
            'dibatalkan' => 'cancelled',
        ];
        $bookingIds = [];
        foreach ($legacyStatuses as $legacyStatus => $englishStatus) {
            $bookingIds[$legacyStatus] = DB::table('pemesanan')->insertGetId([
                'kode_booking' => 'BS-MIG-' . strtoupper(substr(md5($legacyStatus), 0, 6)),
                'user_id' => $userId,
                'destinasi_id' => $destinationId,
                'nama_pemesan' => 'Migration Customer',
                'alamat' => null,
                'no_telepon' => '08123456789',
                'email' => 'migration@example.com',
                'tanggal_kunjungan' => now()->addDay()->toDateString(),
                'jumlah_tiket' => 1,
                'total_pembayaran' => 10000,
                'status' => $legacyStatus,
                'batas_waktu_pembayaran' => now()->addDay()->toDateTimeString(),
                'alasan' => null,
                'dana_dikembalikan' => false,
                'tgl_dana_dikembalikan' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $paymentAccountId = DB::table('rekening_pembayaran')->insertGetId([
            'jenis' => 'bank',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Bali Scenic',
            'gambar_qris' => null,
            'is_aktif' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $paymentId = DB::table('pembayaran')->insertGetId([
            'pemesanan_id' => $bookingIds['menunggu_pembayaran'],
            'rekening_id' => $paymentAccountId,
            'bukti_transfer' => 'proof.jpg',
            'tanggal_upload' => $now,
            'status_verifikasi' => 'menunggu',
            'alasan_tidak_valid' => null,
            'tanggal_verifikasi' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $reviewId = DB::table('ulasan')->insertGetId([
            'pemesanan_id' => $bookingIds['dibayar'],
            'destinasi_id' => $destinationId,
            'rating' => 5,
            'komentar' => 'Preserved review',
            'status_moderasi' => 'disetujui',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $notificationId = DB::table('notifikasi')->insertGetId([
            'user_id' => $userId,
            'pemesanan_id' => $bookingIds['menunggu_pembayaran'],
            'judul' => 'Booking update',
            'pesan' => 'Preserved notification',
            'sudah_dibaca' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $attemptId = DB::table('payment_attempts')->insertGetId([
            'pemesanan_id' => $bookingIds['menunggu_pembayaran'],
            'order_id' => 'BS-PRESERVED-ATTEMPT',
            'gross_amount' => 10000,
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $migration->up();

        $this->assertDatabaseHas('users', ['id' => $userId, 'name' => 'Migration Customer']);
        $this->assertDatabaseHas('destinations', ['id' => $destinationId, 'name' => 'Migration Destination']);
        $this->assertDatabaseHas('destination_photos', ['id' => $photoId, 'destination_id' => $destinationId, 'image_path' => 'migration/photo.jpg']);
        $this->assertDatabaseHas('payments', ['id' => $paymentId, 'booking_id' => $bookingIds['menunggu_pembayaran'], 'payment_account_id' => $paymentAccountId]);
        $this->assertDatabaseHas('reviews', ['id' => $reviewId, 'booking_id' => $bookingIds['dibayar'], 'comment' => 'Preserved review']);
        $this->assertDatabaseHas('user_notifications', ['id' => $notificationId, 'booking_id' => $bookingIds['menunggu_pembayaran']]);
        $this->assertDatabaseHas('payment_attempts', ['id' => $attemptId, 'booking_id' => $bookingIds['menunggu_pembayaran'], 'order_id' => 'BS-PRESERVED-ATTEMPT']);

        foreach ($legacyStatuses as $legacyStatus => $englishStatus) {
            $this->assertDatabaseHas('bookings', [
                'id' => $bookingIds[$legacyStatus],
                'status' => $englishStatus,
            ]);
        }

        $booking = Booking::with(['user', 'destination', 'payments', 'review', 'userNotifications', 'paymentAttempts'])
            ->findOrFail($bookingIds['menunggu_pembayaran']);
        $this->assertSame($userId, $booking->user->id);
        $this->assertSame($destinationId, $booking->destination->id);
        $this->assertSame($paymentId, $booking->payments->firstOrFail()->id);
        $this->assertSame($notificationId, $booking->userNotifications->firstOrFail()->id);
        $this->assertSame($attemptId, $booking->paymentAttempts->firstOrFail()->id);
        $this->assertSame(
            $reviewId,
            Booking::with('review')->findOrFail($bookingIds['dibayar'])->review->id
        );

        Schema::disableForeignKeyConstraints();
        $migration->down();
        Schema::enableForeignKeyConstraints();

        $this->assertDatabaseHas('pemesanan', [
            'id' => $bookingIds['menunggu_pembayaran'],
            'status' => 'menunggu_pembayaran',
        ]);
        $this->assertDatabaseHas('payment_attempts', [
            'id' => $attemptId,
            'pemesanan_id' => $bookingIds['menunggu_pembayaran'],
            'order_id' => 'BS-PRESERVED-ATTEMPT',
        ]);

        Schema::disableForeignKeyConstraints();
        $migration->up();
        Schema::enableForeignKeyConstraints();
    }
}
