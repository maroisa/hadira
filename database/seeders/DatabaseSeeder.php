<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\Jadwal;
use App\Models\Kehadiran;
use App\Models\PengajuanIzin;
use App\Models\Pengguna;
use App\Models\PenjadwalanPengguna;
use App\Models\StatusJadwal;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        foreach (['admin', 'manager', 'karyawan'] as $namaJabatan) {
            Jabatan::query()->firstOrCreate(['nama' => $namaJabatan]);
        }

        $jadwalNormal = Jadwal::query()->firstOrCreate(
            ['nama' => 'Jam Normal'],
            ['jam_masuk' => '08:00:00', 'jam_pulang' => '17:00:00'],
        );
        Jadwal::query()->firstOrCreate(
            ['nama' => 'Jam Lembur'],
            ['jam_masuk' => '08:00:00', 'jam_pulang' => '20:00:00'],
        );
        $jadwalJumat = Jadwal::query()->firstOrCreate(
            ['nama' => 'Jam Khusus Jumat'],
            ['jam_masuk' => '08:00:00', 'jam_pulang' => '16:30:00'],
        );

        $statusWfo = StatusJadwal::query()->firstOrCreate(['nama' => 'Hadir (di kantor)']);
        $statusWfh = StatusJadwal::query()->firstOrCreate(['nama' => 'Hadir (dari rumah)']);
        $statusIzin = StatusJadwal::query()->firstOrCreate(['nama' => 'Izin']);
        $statusSakit = StatusJadwal::query()->firstOrCreate(['nama' => 'Sakit']);
        StatusJadwal::query()->firstOrCreate(['nama' => 'Cuti']);

        $this->call([
            PenggunaSeeder::class,
        ]);

        $karyawanAktif = Pengguna::query()
            ->where('aktif', true)
            ->whereHas('jabatan', fn ($q) => $q->where('nama', 'karyawan'))
            ->orderBy('id')
            ->get();

        // Buat riwayat 21 hari ke belakang hingga 5 hari ke depan (konversi seedHistory dari public/js/data/seed.js).
        for ($selisih = 21; $selisih >= -5; $selisih--) {
            $tanggal = today()->subDays($selisih);

            if ($selisih !== 0 && $tanggal->isWeekend()) {
                continue;
            }

            foreach ($karyawanAktif as $indeks => $karyawan) {
                $jadwalHari = $tanggal->isFriday() ? $jadwalJumat : $jadwalNormal;
                $angkaPola = abs($selisih + $indeks);

                if ($selisih > 0 && $angkaPola % 13 === 0) {
                    $status = $statusIzin;
                    $catatanJadwal = 'Keperluan keluarga';
                } elseif ($selisih > 0 && $angkaPola % 11 === 0) {
                    $status = $statusSakit;
                    $catatanJadwal = 'Pemulihan kesehatan';
                } elseif ($angkaPola % 5 === 0) {
                    $status = $statusWfh;
                    $catatanJadwal = null;
                } else {
                    $status = $statusWfo;
                    $catatanJadwal = null;
                }

                $penjadwalan = PenjadwalanPengguna::query()->updateOrCreate(
                    [
                        'pengguna_id' => $karyawan->id,
                        'tanggal' => $tanggal->toDateString(),
                    ],
                    [
                        'jadwal_id' => $jadwalHari->id,
                        'status_id' => $status->id,
                        'catatan' => $catatanJadwal,
                    ],
                );

                // Untuk hari yang sudah lewat dan berstatus Hadir, catat kehadiran.
                if ($selisih > 0 && in_array($status->id, [$statusWfo->id, $statusWfh->id], true)) {
                    $terlambat = $angkaPola % 7 === 0;
                    $menitMasuk = $terlambat ? (10 + ($indeks % 15)) : (48 + ($indeks % 11));
                    $jamMasuk = $terlambat ? 8 : 7;

                    Kehadiran::query()->updateOrCreate(
                        ['penjadwalan_pengguna_id' => $penjadwalan->id],
                        [
                            'waktu_masuk' => $tanggal->copy()->setTime($jamMasuk, $menitMasuk),
                            'waktu_keluar' => $tanggal->copy()->setTime(17, 2 + ($indeks % 15)),
                            'lokasi_masuk' => $status->id === $statusWfh->id ? 'Dari rumah' : config('absensi.lokasi_kantor'),
                            'lokasi_keluar' => $status->id === $statusWfh->id ? 'Dari rumah' : config('absensi.lokasi_kantor'),
                            'catatan' => $status->id === $statusWfh->id ? 'Dari rumah' : 'Kantor Pusat',
                        ] + $this->koordinatContoh($status->id === $statusWfh->id, $indeks),
                    );
                }

                // Untuk hari ini, sebagian rekan sudah absen masuk agar dashboard admin juga menampilkan data langsung,
                // sementara Ayu Lestari siap mencoba tombol Absen Masuk / Pulang.
                if ($selisih === 0 && $indeks > 0 && $indeks <= 4) {
                    $terlambat = $indeks === 3;
                    Kehadiran::query()->updateOrCreate(
                        ['penjadwalan_pengguna_id' => $penjadwalan->id],
                        [
                            'waktu_masuk' => today()->setTime($terlambat ? 8 : 7, $terlambat ? 14 : (50 + $indeks)),
                            'waktu_keluar' => null,
                            'lokasi_masuk' => config('absensi.lokasi_kantor'),
                            'lokasi_keluar' => null,
                            'catatan' => 'Kantor Pusat',
                            'lat_keluar' => null,
                            'lng_keluar' => null,
                            'akurasi_keluar' => null,
                            'status_lokasi_keluar' => null,
                        ] + $this->koordinatContoh(false, $indeks),
                    );
                }
            }
        }

        // Contoh pengajuan yang menunggu persetujuan admin.
        foreach ($karyawanAktif->take(2) as $urutan => $karyawan) {
            $mulai = today()->addWeekdays(3 + $urutan)->toDateString();

            // Kunci pada alasan (bukan tanggal) supaya seeder aman dijalankan berulang di hari berbeda.
            PengajuanIzin::query()->firstOrCreate(
                [
                    'pengguna_id' => $karyawan->id,
                    'alasan' => $urutan === 0 ? 'Acara keluarga di luar kota' : 'Mengurus dokumen kependudukan',
                ],
                [
                    'jenis' => $urutan === 0 ? 'Cuti' : 'Izin',
                    'tanggal_mulai' => $mulai,
                    'tanggal_selesai' => $mulai,
                    'status' => PengajuanIzin::MENUNGGU,
                ],
            );
        }

    }

    /**
     * Koordinat contoh: WFO beberapa meter dari titik kantor, WFH di sekitar Solo.
     *
     * @return array<string, mixed>
     */
    private function koordinatContoh(bool $dariRumah, int $indeks): array
    {
        $geser = ($indeks % 5) * 0.00006;
        $lat = $dariRumah ? -7.5605 - ($indeks * 0.004) : (float) config('absensi.kantor_lat') + $geser;
        $lng = $dariRumah ? 110.8120 + ($indeks * 0.003) : (float) config('absensi.kantor_lng') - $geser;
        $status = $dariRumah ? Kehadiran::LOKASI_WFH : Kehadiran::LOKASI_VALID;

        return [
            'lat_masuk' => $lat,
            'lng_masuk' => $lng,
            'akurasi_masuk' => 12 + $indeks,
            'status_lokasi_masuk' => $status,
            'lat_keluar' => $lat,
            'lng_keluar' => $lng,
            'akurasi_keluar' => 15 + $indeks,
            'status_lokasi_keluar' => $status,
        ];
    }
}
