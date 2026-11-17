<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemesanan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_booking', 20)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('destinasi_id')->constrained('destinasi')->restrictOnDelete();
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
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemesanan');
    }
};
