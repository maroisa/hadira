<?php

use App\Models\Pengguna;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_izins', function (Blueprint $table): void {
            $table->id();
            $table->foreignIdFor(Pengguna::class)->constrained();
            $table->string('jenis', 10);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('alasan', 150);
            $table->string('status', 10)->default('menunggu');
            $table->foreignId('diproses_oleh')->nullable()->constrained('penggunas')->nullOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->string('catatan_admin', 150)->nullable();
            $table->timestamps();

            $table->index(['pengguna_id', 'status']);
            $table->index(['status', 'tanggal_mulai']);
        });

        // Status "Cuti" dipisah dari "Izin" supaya sisa cuti tidak terpotong oleh izin biasa.
        // Database baru diisi oleh seeder; di sini hanya melengkapi database yang sudah berisi data.
        $statusSudahAda = DB::table('status_jadwals')->exists();
        if ($statusSudahAda && DB::table('status_jadwals')->where('nama', 'Cuti')->doesntExist()) {
            DB::table('status_jadwals')->insert(['nama' => 'Cuti', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_izins');
    }
};
