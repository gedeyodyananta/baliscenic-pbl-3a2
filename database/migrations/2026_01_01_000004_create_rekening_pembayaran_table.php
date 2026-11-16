<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tabel rekening_pembayaran
 * Menyimpan rekening bank dan/atau QRIS tujuan pembayaran
 * Dikelola oleh Admin
 * gambar_qris: path file gambar QR Code
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekening_pembayaran', function (Blueprint $table) {
            $table->id('id_rekening');
            $table->enum('jenis', ['bank', 'qris'])->default('bank');
            $table->string('nama_bank', 50)->nullable();
            $table->string('nomor_rekening', 30)->nullable();
            $table->string('atas_nama', 100)->nullable();
            $table->string('gambar_qris', 255)->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekening_pembayaran');
    }
};
