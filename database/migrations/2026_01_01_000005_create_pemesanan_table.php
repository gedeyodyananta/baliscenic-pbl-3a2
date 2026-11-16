<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tabel pemesanan
 *
 * Status (6 nilai sesuai ERD):
 *   menunggu_pembayaran  → baru dibuat, menunggu Customer bayar
 *   menunggu_verifikasi  → bukti sudah diupload, menunggu verifikasi sistem/admin
 *   dibayar              → pembayaran terverifikasi valid
 *   selesai              → otomatis setelah tanggal kunjungan terlewat (dari dibayar)
 *   kedaluwarsa          → batas waktu bayar habis atau tgl kunjungan lewat saat belum bayar
 *   dibatalkan           → dibatalkan Customer (saat menunggu_pembayaran) atau Admin (saat dibayar)
 *
 * Catatan desain:
 *   - Satu pemesanan = satu destinasi (FK id_destinasi)
 *   - Tidak ada FK ke tiket/kuota karena tidak ada tabel tiket
 *   - total_pembayaran = destinasi.harga_tiket × jumlah_tiket (dihitung saat simpan)
 *   - Jika destinasi sudah punya pemesanan → destinasi tidak bisa dihapus (RESTRICT)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemesanan', function (Blueprint $table) {
            $table->id('id_pemesanan');
            $table->string('kode_booking', 20)->unique();
            $table->foreignId('id_user')
                  ->constrained('users', 'id_user')
                  ->cascadeOnDelete();
            $table->foreignId('id_destinasi')
                  ->constrained('destinasi', 'id_destinasi')
                  ->restrictOnDelete();
            $table->string('nama_pemesan', 100);
            $table->string('alamat', 255)->nullable();
            $table->string('no_telepon', 20);
            $table->string('email', 100);
            $table->date('tanggal_kunjungan');
            $table->unsignedInteger('jumlah_tiket');
            $table->decimal('total_pembayaran', 12, 2);
            $table->enum('status', [
                'menunggu_pembayaran',
                'menunggu_verifikasi',
                'dibayar',
                'selesai',
                'kedaluwarsa',
                'dibatalkan',
            ])->default('menunggu_pembayaran');
            $table->dateTime('batas_waktu_pembayaran')->nullable();
            $table->text('alasan')->nullable();
            $table->boolean('dana_dikembalikan')->default(false);
            $table->dateTime('tgl_dana_dikembalikan')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemesanan');
    }
};
