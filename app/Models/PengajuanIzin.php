<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Database\Factories\PengajuanIzinFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanIzin extends Model
{
    /** @use HasFactory<PengajuanIzinFactory> */
    use HasFactory;

    public const JENIS = ['Izin', 'Sakit', 'Cuti'];

    public const MENUNGGU = 'menunggu';

    public const DISETUJUI = 'disetujui';

    public const DITOLAK = 'ditolak';

    protected $fillable = [
        'pengguna_id',
        'jenis',
        'tanggal_mulai',
        'tanggal_selesai',
        'alasan',
        'status',
        'diproses_oleh',
        'diproses_pada',
        'catatan_admin',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'diproses_pada' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class);
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diproses_oleh');
    }

    /**
     * Pengajuan yang masih berlaku (menunggu atau sudah disetujui) dan beririsan dengan rentang tanggal.
     *
     * @param  Builder<PengajuanIzin>  $query
     */
    public function scopeBeririsan(Builder $query, string $mulai, string $selesai): void
    {
        $query->whereIn('status', [self::MENUNGGU, self::DISETUJUI])
            ->whereDate('tanggal_mulai', '<=', $selesai)
            ->whereDate('tanggal_selesai', '>=', $mulai);
    }

    public function masihMenunggu(): bool
    {
        return $this->status === self::MENUNGGU;
    }

    public function periode(): CarbonPeriod
    {
        return CarbonPeriod::create($this->tanggal_mulai, $this->tanggal_selesai);
    }

    /**
     * Jumlah hari kerja (Senin-Jumat) dalam rentang pengajuan. Akhir pekan tidak memotong jatah.
     */
    protected function jumlahHari(): Attribute
    {
        return Attribute::get(fn (): int => self::hitungHariKerja($this->tanggal_mulai, $this->tanggal_selesai));
    }

    public static function hitungHariKerja(CarbonInterface $mulai, CarbonInterface $selesai): int
    {
        return collect(CarbonPeriod::create($mulai, $selesai))
            ->reject(fn (CarbonInterface $tanggal): bool => $tanggal->isWeekend())
            ->count();
    }

    protected function labelTanggal(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->tanggal_mulai->isSameDay($this->tanggal_selesai)) {
                return $this->tanggal_mulai->translatedFormat('d M Y');
            }

            return $this->tanggal_mulai->translatedFormat('d M').' – '.$this->tanggal_selesai->translatedFormat('d M Y');
        });
    }

    protected function labelStatus(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->status) {
            self::DISETUJUI => 'Disetujui',
            self::DITOLAK => 'Ditolak',
            default => 'Menunggu',
        });
    }

    protected function kelasBadge(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->status) {
            self::DISETUJUI => 'badge-hadir',
            self::DITOLAK => 'badge-ditolak',
            default => 'badge-terlambat',
        });
    }
}
