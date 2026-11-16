<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tabel ulasan
 *
 * id_pemesanan UNIQUE → satu pemesanan hanya bisa satu ulasan
 * Hanya bisa dibuat jika status pemesanan = dibayar (tgl kunjungan sudah tiba) atau selesai
 * Tidak menyimpan id_admin (moderasi tidak mencatat siapa yang memoderasi)
 *
 * id_destinasi disimpan langsung di ulasan (FK) agar ulasan bisa
 * ditampilkan di halaman destinasi tanpa JOIN ke pemesanan
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ulasan', function (Blueprint $table) {
            $table->id('id_ulasan');
            $table->foreignId('id_pemesanan')
                  ->unique()
                  ->constrained('pemesanan', 'id_pemesanan')
                  ->restrictOnDelete();
            $table->foreignId('id_destinasi')
                  ->constrained('destinasi', 'id_destinasi')
                  ->restrictOnDelete();
            $table->unsignedTinyInteger('rating');   // 1–5
            $table->text('komentar')->nullable();
            $table->enum('status_moderasi', ['menunggu', 'disetujui'])->default('menunggu');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ulasan');
    }
};
