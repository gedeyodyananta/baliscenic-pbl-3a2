<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tabel notifikasi
 *
 * Notifikasi di dalam website saja — tidak dikirim via email/WA
 * id_pemesanan nullable → notifikasi tidak selalu terkait pemesanan
 * Jika user dihapus → notifikasi ikut terhapus (CASCADE)
 * Jika pemesanan dihapus → id_pemesanan jadi NULL (SET NULL)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id('id_notifikasi');
            $table->foreignId('id_user')
                  ->constrained('users', 'id_user')
                  ->cascadeOnDelete();
            $table->foreignId('id_pemesanan')
                  ->nullable()
                  ->constrained('pemesanan', 'id_pemesanan')
                  ->nullOnDelete();
            $table->string('judul', 150);
            $table->text('pesan');
            $table->boolean('sudah_dibaca')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
