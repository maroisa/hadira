<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kehadirans', function (Blueprint $table): void {
            $table->decimal('lat_masuk', 10, 7)->nullable()->after('lokasi_masuk');
            $table->decimal('lng_masuk', 10, 7)->nullable()->after('lat_masuk');
            $table->unsignedInteger('akurasi_masuk')->nullable()->after('lng_masuk');
            $table->string('status_lokasi_masuk', 20)->nullable()->after('akurasi_masuk');

            $table->decimal('lat_keluar', 10, 7)->nullable()->after('lokasi_keluar');
            $table->decimal('lng_keluar', 10, 7)->nullable()->after('lat_keluar');
            $table->unsignedInteger('akurasi_keluar')->nullable()->after('lng_keluar');
            $table->string('status_lokasi_keluar', 20)->nullable()->after('akurasi_keluar');
        });
    }

    public function down(): void
    {
        Schema::table('kehadirans', function (Blueprint $table): void {
            $table->dropColumn([
                'lat_masuk', 'lng_masuk', 'akurasi_masuk', 'status_lokasi_masuk',
                'lat_keluar', 'lng_keluar', 'akurasi_keluar', 'status_lokasi_keluar',
            ]);
        });
    }
};
