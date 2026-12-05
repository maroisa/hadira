<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PenjadwalanPengguna extends Model
{
    /**
     * Status jadwal yang berarti karyawan memang tidak masuk (hasil pengajuan yang disetujui).
     */
    public const STATUS_TIDAK_HADIR = ['Izin', 'Sakit', 'Cuti'];

    public $timestamps = false;

    protected $table = 'penjadwalan_penggunas';

    protected $fillable = [
        'pengguna_id',
        'jadwal_id',
        'status_id',
        'tanggal',
        'catatan',
    ];

    protected function tanggal(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): ?Carbon => $value !== null ? Carbon::parse($value)->startOfDay() : null,
            set: fn (mixed $value): ?string => $value !== null ? Carbon::parse($value)->toDateString() : null,
        );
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
        return $this->hasOne(Kehadiran::class, 'penjadwalan_pengguna_id');
    }

    protected function terlambat(): Attribute
    {
        return Attribute::get(function (): bool {
            if (! $this->kehadiran?->waktu_masuk || ! $this->jadwal?->jam_masuk) {
                return false;
            }

            return $this->kehadiran->waktu_masuk->format('H:i') > substr((string) $this->jadwal->jam_masuk, 0, 5);
        });
    }

    protected function statusTampil(): Attribute
    {
        return Attribute::get(function (): string {
            $namaStatus = $this->status?->nama ?? '';

            if (in_array($namaStatus, self::STATUS_TIDAK_HADIR, true)) {
                return $namaStatus;
            }

            if ($this->kehadiran !== null) {
                return $this->terlambat ? 'Terlambat' : 'Hadir';
            }

            if ($this->tanggal !== null && ($this->tanggal->isToday() || $this->tanggal->isFuture())) {
                return 'Terjadwal';
            }

            return 'Tanpa Keterangan';
        });
    }

    protected function kelasBadge(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->status_tampil) {
            'Hadir' => 'badge-hadir',
            'Terlambat' => 'badge-terlambat',
            'Izin' => 'badge-izin',
            'Sakit' => 'badge-sakit',
            'Cuti' => 'badge-cuti',
            'Tanpa Keterangan' => 'badge-alpa',
            default => 'badge-nonaktif',
        });
    }

    /**
     * Jadwal yang sudah punya absen masuk dikunci: tidak boleh diubah atau dihapus siapa pun.
     */
    protected function terkunci(): Attribute
    {
        return Attribute::get(fn (): bool => $this->kehadiran !== null);
    }

    /**
     * Jadwal hari lampau tanpa absen hanya boleh diubah menjadi Izin, Sakit, atau Cuti.
     */
    protected function sudahLewat(): Attribute
    {
        return Attribute::get(fn (): bool => $this->tanggal !== null && $this->tanggal->isPast() && ! $this->tanggal->isToday());
    }

    protected function bisaDihapus(): Attribute
    {
        return Attribute::get(fn (): bool => ! $this->terkunci && ! $this->sudah_lewat);
    }

    /**
     * Sudah absen masuk, tetapi hari sudah berganti tanpa absen pulang.
     */
    protected function lupaAbsenPulang(): Attribute
    {
        return Attribute::get(fn (): bool => $this->kehadiran !== null
            && $this->kehadiran->waktu_keluar === null
            && $this->sudah_lewat);
    }

    protected function keterangan(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->lupa_absen_pulang) {
                return 'Tidak absen pulang';
            }

            if (! empty($this->kehadiran?->catatan)) {
                return $this->kehadiran->catatan;
            }

            if (! empty($this->catatan)) {
                return $this->catatan;
            }

            $namaStatus = $this->status?->nama ?? '';

            // 'WFH' tetap dikenali untuk data lama
            if (str_contains($namaStatus, 'rumah') || str_contains($namaStatus, 'WFH')) {
                return 'Kerja dari rumah';
            }

            if (str_starts_with($namaStatus, 'Hadir')) {
                return 'Kantor Pusat';
            }

            return $namaStatus !== '' ? $namaStatus : '—';
        });
    }

    /**
     * Keterangan yang benar-benar ditulis orang (alasan, catatan admin, dll).
     * Label bawaan seperti "Kantor Pusat" atau "Tidak absen pulang" disaring karena
     * sudah terlihat dari kolom lokasi, jam pulang, atau status.
     */
    protected function catatanTambahan(): Attribute
    {
        return Attribute::get(function (): ?string {
            $bawaan = [
                '—',
                'Tidak absen pulang',
                'Kerja dari rumah',
                'Dari rumah',
                'Kantor Pusat',
                (string) config('absensi.lokasi_kantor', 'Kantor Pusat'),
                (string) $this->status?->nama,
                $this->status_tampil,
            ];

            return in_array($this->keterangan, $bawaan, true) ? null : $this->keterangan;
        });
    }
}
