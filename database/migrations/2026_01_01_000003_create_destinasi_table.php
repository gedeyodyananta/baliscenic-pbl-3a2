<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tabel destinasi
 * Tidak ada tabel tiket/kuota — harga tiket disimpan di sini
 * Satu pemesanan = satu destinasi dengan jumlah_tiket bebas
 * total_pembayaran = harga_tiket × jumlah_tiket
 *
 * Tabel foto_destinasi
 * Foto destinasi dipisah ke tabel tersendiri (1 destinasi bisa banyak foto)
 * Jika destinasi dihapus → foto ikut terhapus (CASCADE)
 * Jika destinasi sudah punya pemesanan → tidak bisa dihapus (RESTRICT di pemesanan)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destinasi', function (Blueprint $table) {
            $table->id('id_destinasi');
            $table->string('nama_destinasi', 150);
            $table->text('deskripsi')->nullable();
            $table->string('lokasi', 255)->nullable();
            $table->string('jenis_wisata_alam', 50)->nullable();
            $table->text('informasi_lainnya')->nullable();
            $table->decimal('harga_tiket', 12, 2)->default(0);
            $table->string('slug')->unique();
            $table->boolean('is_aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('foto_destinasi', function (Blueprint $table) {
            $table->id('id_foto');
            $table->foreignId('id_destinasi')
                  ->constrained('destinasi', 'id_destinasi')
                  ->cascadeOnDelete();
            $table->string('path_foto', 255);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foto_destinasi');
        Schema::dropIfExists('destinasi');
    }
};
