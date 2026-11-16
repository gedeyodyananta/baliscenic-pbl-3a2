<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tabel pembayaran
 *
 * Relasi 1:N ke pemesanan karena Customer bisa upload ulang bukti
 * bila bukti sebelumnya dinyatakan tidak valid.
 *
 * status_verifikasi (3 nilai):
 *   menunggu   → baru diupload
 *   valid      → terverifikasi, pemesanan → dibayar
 *   tidak_valid → ditolak, pemesanan kembali → menunggu_pembayaran
 *
 * Tidak menyimpan id_admin karena verifikasi dilakukan oleh sistem
 * (otomatis, bukan manual oleh Admin sesuai catatan desain ERD).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id('id_pembayaran');
            $table->foreignId('id_pemesanan')
                  ->constrained('pemesanan', 'id_pemesanan')
                  ->cascadeOnDelete();
            $table->foreignId('id_rekening')
                  ->constrained('rekening_pembayaran', 'id_rekening')
                  ->restrictOnDelete();
            $table->string('bukti_transfer', 255);
            $table->dateTime('tanggal_upload');
            $table->enum('status_verifikasi', ['menunggu', 'valid', 'tidak_valid'])
                  ->default('menunggu');
            $table->text('alasan_tidak_valid')->nullable();
            $table->dateTime('tanggal_verifikasi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
