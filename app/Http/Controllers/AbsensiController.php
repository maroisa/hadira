<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use App\Models\PenjadwalanPengguna;
use App\Models\StatusJadwal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AbsensiController extends Controller
{
    // Jika admin belum meng-assign jadwal hari ini, pakai jadwal & status default.
    // id 1 = "Jam Normal" (jadwals), id 1 = "Hadir (WFO)" (status_jadwals) sesuai DatabaseSeeder.
    private const JADWAL_DEFAULT = 1;
    private const STATUS_DEFAULT = 1;

    /** Tombol "Absen masuk". */
    public function masuk(Request $request): RedirectResponse
    {
        $data = $this->validasiLokasi($request);

        return DB::transaction(function () use ($request, $data) {
            $jadwal = PenjadwalanPengguna::with(['status', 'kehadiran'])->firstOrCreate(
                ['pengguna_id' => $request->user()->id, 'tanggal' => today()->toDateString()],
                ['jadwal_id' => self::JADWAL_DEFAULT, 'status_id' => self::STATUS_DEFAULT],
            );

            if (in_array($jadwal->status?->nama, StatusJadwal::TIDAK_MASUK, true)) {
                return back()->with('error', 'Hari ini kamu berstatus '.$jadwal->status->nama.', tidak perlu absen.');
            }

            if ($jadwal->kehadiran) {
                return back()->with('error', 'Kamu sudah absen masuk hari ini.');
            }

            Kehadiran::create([
                'penjadwalan_pengguna_id' => $jadwal->id,
                'catatan' => $data['catatan'] ?? null,
                'waktu_masuk' => now(),
                'lokasi_masuk' => $data['lokasi'],
            ]);

            return back()->with('success', 'Absen masuk tercatat pukul '.now()->format('H:i').'.');
        });
    }

    /** Tombol "Absen pulang". */
    public function pulang(Request $request): RedirectResponse
    {
        $data = $this->validasiLokasi($request);

        $kehadiran = Kehadiran::whereHas('penjadwalan', fn ($q) => $q
            ->where('pengguna_id', $request->user()->id)
            ->whereDate('tanggal', today()))
            ->first();

        if (! $kehadiran) {
            return back()->with('error', 'Kamu belum absen masuk hari ini.');
        }

        if ($kehadiran->waktu_keluar) {
            return back()->with('error', 'Kamu sudah absen pulang hari ini.');
        }

        $kehadiran->update([
            'waktu_keluar' => now(),
            'lokasi_keluar' => $data['lokasi'],
            'catatan' => $data['catatan'] ?? $kehadiran->catatan,
        ]);

        return back()->with('success', 'Absen pulang tercatat pukul '.now()->format('H:i').'.');
    }

    /**
     * Form mengirim latitude & longitude (dari navigator.geolocation).
     * Disimpan di kolom lokasi_* sebagai teks "lat,lng". Kalau lokasi tidak ada (mis. WFH) disimpan "-".
     */
    private function validasiLokasi(Request $request): array
    {
        $v = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $v['lokasi'] = isset($v['latitude'], $v['longitude'])
            ? $v['latitude'].','.$v['longitude']
            : '-';

        return $v;
    }
}
