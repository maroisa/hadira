<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kehadiran extends Model
{
    public const LOKASI_VALID = 'valid';

    public const LOKASI_TIDAK_TERVERIFIKASI = 'tidak_terverifikasi';

    public const LOKASI_WFH = 'wfh';

    protected $fillable = [
        'penjadwalan_pengguna_id',
        'catatan',
        'waktu_masuk',
        'waktu_keluar',
        'lokasi_masuk',
        'lokasi_keluar',
        'lat_masuk',
        'lng_masuk',
        'akurasi_masuk',
        'status_lokasi_masuk',
        'lat_keluar',
        'lng_keluar',
        'akurasi_keluar',
        'status_lokasi_keluar',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_masuk' => 'datetime',
            'waktu_keluar' => 'datetime',
            'lat_masuk' => 'float',
            'lng_masuk' => 'float',
            'akurasi_masuk' => 'integer',
            'lat_keluar' => 'float',
            'lng_keluar' => 'float',
            'akurasi_keluar' => 'integer',
        ];
    }

    public function penjadwalan(): BelongsTo
    {
        return $this->belongsTo(PenjadwalanPengguna::class, 'penjadwalan_pengguna_id');
    }

    /**
     * Ringkasan lokasi absen untuk tampilan: label, kelas badge, dan tautan peta.
     *
     * @return array{label: string, kelas: string, peta: ?string}|null
     */
    public function infoLokasi(string $saat = 'masuk'): ?array
    {
        $status = $this->{'status_lokasi_'.$saat};
        $lat = $this->{'lat_'.$saat};
        $lng = $this->{'lng_'.$saat};

        if ($status === null) {
            return null;
        }

        $peta = ($lat !== null && $lng !== null) ? 'https://www.google.com/maps?q='.$lat.','.$lng : null;

        return match ($status) {
            self::LOKASI_VALID => [
                'label' => 'Di kantor · '.$this->jarakDariKantor($lat, $lng).' m',
                'kelas' => 'badge-hadir',
                'peta' => $peta,
            ],
            self::LOKASI_WFH => ['label' => 'WFH', 'kelas' => 'badge-izin', 'peta' => $peta],
            default => ['label' => 'Tidak terverifikasi', 'kelas' => 'badge-terlambat', 'peta' => $peta],
        };
    }

    private function jarakDariKantor(?float $lat, ?float $lng): int
    {
        if ($lat === null || $lng === null) {
            return 0;
        }

        $dLat = deg2rad((float) config('absensi.kantor_lat') - $lat);
        $dLng = deg2rad((float) config('absensi.kantor_lng') - $lng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat)) * cos(deg2rad((float) config('absensi.kantor_lat'))) * sin($dLng / 2) ** 2;

        return (int) round(6371000 * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }
}
