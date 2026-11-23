<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PenjadwalanPengguna extends Model
{
    public $timestamps = false; // tabelnya memang tidak punya created_at/updated_at

    protected $fillable = ['pengguna_id', 'jadwal_id', 'status_id', 'tanggal'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class);
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(StatusJadwal::class, 'status_id');
    }

    public function kehadiran(): HasOne
    {
        return $this->hasOne(Kehadiran::class);
    }

    /**
     * Status untuk tampilan: Hadir | Terlambat | Izin | Sakit | Tanpa keterangan | Belum absen.
     * Dihitung dari jadwal + waktu absen (tidak ada kolom status di tabel kehadirans).
     */
    public function getStatusKehadiranAttribute(): string
    {
        $namaStatus = $this->status?->nama;
        if (in_array($namaStatus, StatusJadwal::TIDAK_MASUK, true)) {
            return $namaStatus;
        }

        $absen = $this->kehadiran;
        if (! $absen) {
            return $this->tanggal->lt(today()) ? 'Tanpa keterangan' : 'Belum absen';
        }

        $batas = Carbon::parse($this->tanggal->format('Y-m-d').' '.$this->jadwal->jam_masuk);

        return $absen->waktu_masuk->gt($batas) ? 'Terlambat' : 'Hadir';
    }

    /** Hitung ringkasan (kartu statistik) dari kumpulan baris. */
    public static function ringkasan(Collection $rows): array
    {
        $hitung = $rows->countBy->status_kehadiran;

        return [
            'hadir' => $hitung['Hadir'] ?? 0,
            'terlambat' => $hitung['Terlambat'] ?? 0,
            'izin' => ($hitung['Izin'] ?? 0) + ($hitung['Sakit'] ?? 0),
            'tanpa_keterangan' => $hitung['Tanpa keterangan'] ?? 0,
        ];
    }
}
