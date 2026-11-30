<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use App\Models\PengajuanIzin;
use App\Models\Pengguna;
use App\Models\PenjadwalanPengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $pengguna = $request->user();
        $pengguna->loadMissing('jabatan');

        if ($pengguna->adalahAdmin()) {
            return $this->untukAdmin($pengguna);
        }

        return $this->untukKaryawan($pengguna);
    }

    private function untukKaryawan(Pengguna $pengguna): View
    {
        $milikSaya = fn () => PenjadwalanPengguna::query()
            ->with(['jadwal', 'status', 'kehadiran'])
            ->where('pengguna_id', $pengguna->id);

        $hariIni = $milikSaya()->whereDate('tanggal', today())->first();

        $aksi = 'tidak_ada';
        if ($hariIni !== null) {
            if (! str_starts_with($hariIni->status->nama, 'Hadir')) {
                $aksi = 'libur';
            } elseif ($hariIni->kehadiran === null) {
                $aksi = 'masuk';
            } elseif ($hariIni->kehadiran->waktu_keluar === null) {
                $aksi = 'keluar';
            } else {
                $aksi = 'selesai';
            }
        }

        $bulanIni = $milikSaya()
            ->whereBetween('tanggal', [
                today()->startOfMonth()->toDateString(),
                today()->endOfMonth()->toDateString(),
            ])
            ->get();

        $hitung = $bulanIni->countBy(fn (PenjadwalanPengguna $p): string => Str::slug($p->status_tampil));

        $ringkasan = [
            'hadir' => $hitung->get('hadir', 0),
            'terlambat' => $hitung->get('terlambat', 0),
            'izin' => $hitung->get('izin', 0) + $hitung->get('sakit', 0),
            'sisa_cuti' => max(0, (int) config('absensi.jatah_cuti', 12) - $pengguna->cutiTerpakai(today()->year)),
            'cuti_menunggu' => $pengguna->cutiMenunggu(today()->year),
        ];

        $terbaru = $milikSaya()
            ->whereDate('tanggal', '<=', today())
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('dashboard.karyawan', [
            'salam' => $this->salamWaktu(),
            'namaDepan' => Str::of($pengguna->nama)->trim()->explode(' ')->first(),
            'tanggal' => now()->translatedFormat('l, d F Y'),
            'bulanLabel' => now()->translatedFormat('F Y'),
            'jamSekarang' => now()->format('H:i'),
            'lokasiKantor' => config('absensi.lokasi_kantor'),
            'hariIni' => $hariIni,
            'aksi' => $aksi,
            'ringkasan' => $ringkasan,
            'terbaru' => $terbaru,
        ]);
    }

    private function untukAdmin(Pengguna $pengguna): View
    {
        $totalKaryawan = Pengguna::query()->karyawan()->count();

        $karyawanAktif = Pengguna::query()->karyawan()->where('aktif', true)->count();

        $kueriHariIni = PenjadwalanPengguna::query()->whereDate('tanggal', today());

        $ringkasan = [
            'total_karyawan' => $totalKaryawan,
            'karyawan_aktif' => $karyawanAktif,
            'sudah_absen' => (clone $kueriHariIni)->has('kehadiran')->count(),
            'belum_absen' => (clone $kueriHariIni)
                ->doesntHave('kehadiran')
                ->whereHas('status', fn ($q) => $q->where('nama', 'like', 'Hadir%'))
                ->count(),
            'izin_sakit' => (clone $kueriHariIni)
                ->whereHas('status', fn ($q) => $q->whereIn('nama', PenjadwalanPengguna::STATUS_TIDAK_HADIR))
                ->count(),
            'pengajuan_menunggu' => PengajuanIzin::query()->where('status', PengajuanIzin::MENUNGGU)->count(),
            'lokasi_belum_valid' => Kehadiran::query()
                ->whereDate('waktu_masuk', today())
                ->where('status_lokasi_masuk', Kehadiran::LOKASI_TIDAK_TERVERIFIKASI)
                ->count(),
            'lupa_pulang' => PenjadwalanPengguna::query()
                ->whereBetween('tanggal', [today()->subDays(30)->toDateString(), today()->subDay()->toDateString()])
                ->whereHas('kehadiran', fn ($q) => $q->whereNull('waktu_keluar'))
                ->count(),
        ];

        $mulaiGrafik = today()->subDays(6);
        $dataMingguan = PenjadwalanPengguna::query()
            ->whereBetween('tanggal', [$mulaiGrafik->toDateString(), today()->toDateString()])
            ->has('kehadiran')
            ->get()
            ->countBy(fn (PenjadwalanPengguna $p): string => $p->tanggal->toDateString());

        $pembagi = max(1, $karyawanAktif);
        $grafikMingguan = [];
        for ($i = 6; $i >= 0; $i--) {
            $hari = today()->subDays($i);
            $jumlah = (int) $dataMingguan->get($hari->toDateString(), 0);
            $grafikMingguan[] = [
                'label' => $hari->translatedFormat('D'),
                'tanggal' => $hari->translatedFormat('d M'),
                'jumlah' => $jumlah,
                'tinggi' => max(6, (int) round(($jumlah / $pembagi) * 96)),
                'hari_ini' => $i === 0,
            ];
        }

        $jadwalHariIni = PenjadwalanPengguna::query()
            ->with(['pengguna.jabatan', 'jadwal', 'status', 'kehadiran'])
            ->whereDate('tanggal', today())
            ->orderByDesc(
                Kehadiran::query()
                    ->select('waktu_masuk')
                    ->whereColumn('penjadwalan_pengguna_id', 'penjadwalan_penggunas.id')
                    ->limit(1)
            )
            ->orderBy('id')
            ->limit(10)
            ->get();

        $aktivitasTerbaru = Kehadiran::query()
            ->with(['penjadwalan.pengguna'])
            ->orderByRaw('COALESCE(waktu_keluar, waktu_masuk) DESC')
            ->limit(4)
            ->get();

        return view('dashboard.admin', [
            'salam' => $this->salamWaktu(),
            'namaDepan' => Str::of($pengguna->nama)->trim()->explode(' ')->first(),
            'tanggal' => now()->translatedFormat('l, d F Y'),
            'ringkasan' => $ringkasan,
            'grafikMingguan' => $grafikMingguan,
            'jadwalHariIni' => $jadwalHariIni,
            'aktivitasTerbaru' => $aktivitasTerbaru,
        ]);
    }

    private function salamWaktu(): string
    {
        $jam = now()->hour;

        return match (true) {
            $jam < 11 => 'pagi',
            $jam < 15 => 'siang',
            $jam < 18 => 'sore',
            default => 'malam',
        };
    }
}
