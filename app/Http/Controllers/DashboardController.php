<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use App\Models\PengajuanIzin;
use App\Models\Pengguna;
use App\Models\PenjadwalanPengguna;
use Carbon\CarbonPeriod;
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
            'izin' => $hitung->get('izin', 0) + $hitung->get('sakit', 0) + $hitung->get('cuti', 0),
            'tanpa_keterangan' => $hitung->get('tanpa-keterangan', 0),
            'sisa_cuti' => max(0, (int) config('absensi.jatah_cuti', 12) - $pengguna->cutiTerpakai(today()->year)),
            'cuti_menunggu' => $pengguna->cutiMenunggu(today()->year),
        ];

        // Pita pekan ini (Senin–Minggu): jembatan antara riwayat (yang lewat) dan jadwal (yang akan datang)
        $jadwalPekanIni = $milikSaya()
            ->whereBetween('tanggal', [today()->startOfWeek()->toDateString(), today()->endOfWeek()->toDateString()])
            ->get()
            ->keyBy(fn (PenjadwalanPengguna $p): string => $p->tanggal->toDateString());

        $pekanIni = collect(CarbonPeriod::create(today()->startOfWeek(), today()->endOfWeek()))
            ->map(fn ($hari): array => ['tanggal' => $hari, 'jadwal' => $jadwalPekanIni->get($hari->toDateString())])
            ->all();

        // Tiket izin di balik kartu hadir: pengajuan yang masih menunggu didahulukan,
        // lalu keputusan admin dalam 7 hari terakhir (dicap disetujui/ditolak).
        $pengajuanTerakhir = $pengguna->pengajuanIzin()
            ->with('pemroses')
            ->where(fn ($q) => $q->where('status', PengajuanIzin::MENUNGGU)
                ->orWhere('diproses_pada', '>=', now()->subDays(7)))
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [PengajuanIzin::MENUNGGU])
            ->orderByDesc('id')
            ->first();

        return view('dashboard.karyawan', [
            'salam' => $this->salamWaktu(),
            'namaDepan' => Str::of($pengguna->nama)->trim()->explode(' ')->first(),
            'tanggal' => now()->translatedFormat('l, j F Y'),
            'bulanLabel' => now()->translatedFormat('F Y'),
            'jamSekarang' => now()->format('H:i'),
            'lokasiKantor' => config('absensi.lokasi_kantor'),
            'hariIni' => $hariIni,
            'aksi' => $aksi,
            'ringkasan' => $ringkasan,
            'pekanIni' => $pekanIni,
            'pengajuanTerakhir' => $pengajuanTerakhir,
        ]);
    }

    private function untukAdmin(Pengguna $pengguna): View
    {
        $kueriHariIni = PenjadwalanPengguna::query()->whereDate('tanggal', today());

        $ringkasan = [
            'terjadwal' => (clone $kueriHariIni)->count(),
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
            ->limit(50)
            ->get();

        $pengajuanMenunggu = PengajuanIzin::query()
            ->with('pengguna')
            ->where('status', PengajuanIzin::MENUNGGU)
            ->latest()
            ->limit(4)
            ->get();

        return view('dashboard.admin', [
            'salam' => $this->salamWaktu(),
            'namaDepan' => Str::of($pengguna->nama)->trim()->explode(' ')->first(),
            'tanggal' => now()->translatedFormat('l, j F Y'),
            'ringkasan' => $ringkasan,
            'jadwalHariIni' => $jadwalHariIni,
            'pengajuanMenunggu' => $pengajuanMenunggu,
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
