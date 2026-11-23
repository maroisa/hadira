<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use App\Models\PenjadwalanPengguna;
use App\Models\Pengguna;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Dashboard karyawan: sapaan, status hari ini, ringkasan bulan ini, absensi terbaru. */
    public function karyawan(): View
    {
        $user = auth()->user();

        $hariIni = PenjadwalanPengguna::with(['jadwal', 'status', 'kehadiran'])
            ->where('pengguna_id', $user->id)
            ->whereDate('tanggal', today())
            ->first();

        $bulanIni = PenjadwalanPengguna::with(['jadwal', 'status', 'kehadiran'])
            ->where('pengguna_id', $user->id)
            ->whereBetween('tanggal', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->orderByDesc('tanggal')
            ->get();

        return view('karyawan.dashboard', [
            'user' => $user,
            'hariIni' => $hariIni,                       // null = belum ada jadwal hari ini
            'sudahMasuk' => (bool) $hariIni?->kehadiran,
            'sudahPulang' => (bool) $hariIni?->kehadiran?->waktu_keluar,
            'ringkasan' => PenjadwalanPengguna::ringkasan($bulanIni),
            'terbaru' => $bulanIni->take(4),
        ]);
    }

    /** Beranda admin: angka ringkas karyawan dan kehadiran hari ini. */
    public function admin(): View
    {
        $hariIni = PenjadwalanPengguna::with(['pengguna', 'jadwal', 'status', 'kehadiran'])
            ->whereDate('tanggal', today())
            ->get();

        return view('admin.dashboard', [
            'user' => auth()->user(),
            'totalKaryawan' => Pengguna::count(),
            'karyawanAktif' => Pengguna::where('aktif', true)->count(),
            'ringkasanHariIni' => PenjadwalanPengguna::ringkasan($hariIni),
            'sudahAbsenHariIni' => Kehadiran::whereDate('waktu_masuk', today())->count(),
            'absensiHariIni' => $hariIni,
        ]);
    }
}
