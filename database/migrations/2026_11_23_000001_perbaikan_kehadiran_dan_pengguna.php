<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaikan agar alur absen berjalan:
 * - Saat absen masuk, waktu_keluar/lokasi_keluar belum ada -> harus nullable.
 * - "Ingat saya" di login butuh kolom remember_token.
 * (Sebaiknya digabung ke migration asli oleh anggota yang pegang database.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kehadirans', function (Blueprint $table) {
            $table->string('catatan')->nullable()->change();
            $table->timestamp('waktu_keluar')->nullable()->change();
            $table->string('lokasi_keluar')->nullable()->change();
        });

        Schema::table('penggunas', function (Blueprint $table) {
            $table->rememberToken();
        });
    }

    public function down(): void
    {
        Schema::table('penggunas', function (Blueprint $table) {
            $table->dropRememberToken();
        });

        Schema::table('kehadirans', function (Blueprint $table) {
            $table->string('catatan')->nullable(false)->change();
            $table->timestamp('waktu_keluar')->nullable(false)->change();
            $table->string('lokasi_keluar')->nullable(false)->change();
        });
    }
};
