<?php

namespace App\Http\Controllers;

use App\Models\PenjadwalanPengguna;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Dipakai bersama: karyawan hanya melihat riwayatnya sendiri,
 * admin/manager melihat seluruh karyawan.
 * Query string: ?bulan=2026-10 &status=Terlambat &q=nama (q hanya untuk admin)
 */
class RiwayatController extends Controller
{
    private const PER_HALAMAN = 8;

    public function index(Request $request): View
    {
        $semua = $this->ambilData($request);
        $bulan = $this->bulan($request);

        // Status dihitung di PHP, jadi filter & paging dilakukan pada collection
        $status = $request->query('status');
        $tampil = $status ? $semua->where('status_kehadiran', $status)->values() : $semua;

        $halaman = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            $tampil->forPage($halaman, self::PER_HALAMAN)->values(),
            $tampil->count(),
            self::PER_HALAMAN,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('shared.riwayat', [
            'user' => $request->user(),
            'adalahAdmin' => $request->user()->isAdmin(),
            'riwayat' => $paginator,
            'ringkasan' => PenjadwalanPengguna::ringkasan($semua),
            'bulan' => $bulan,
            'periode' => $bulan->copy()->startOfMonth()->translatedFormat('j').' - '
                .$bulan->copy()->endOfMonth()->translatedFormat('j F Y'),
            'filterStatus' => $status,
            'statusOpsi' => ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Tanpa keterangan'],
        ]);
    }

    /** Tombol "Unduh laporan" -> CSV (bisa dibuka di Excel). */
    public function unduh(Request $request): StreamedResponse
    {
        $semua = $this->ambilData($request);
        if ($status = $request->query('status')) {
            $semua = $semua->where('status_kehadiran', $status);
        }
        $adalahAdmin = $request->user()->isAdmin();
        $nama = 'riwayat-absensi-'.$this->bulan($request)->format('Y-m').'.csv';

        return response()->streamDownload(function () use ($semua, $adalahAdmin) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, array_filter([
                'Tanggal', $adalahAdmin ? 'Karyawan' : null,
                'Jam masuk', 'Jam pulang', 'Status', 'Catatan',
            ], fn ($h) => $h !== null));

            foreach ($semua as $r) {
                fputcsv($out, array_filter([
                    $r->tanggal->format('Y-m-d'),
                    $adalahAdmin ? $r->pengguna->nama : null,
                    $r->kehadiran?->waktu_masuk?->format('H:i') ?? '-',
                    $r->kehadiran?->waktu_keluar?->format('H:i') ?? '-',
                    $r->status_kehadiran,
                    $r->kehadiran?->catatan ?? '',
                ], fn ($c) => $c !== null));
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function ambilData(Request $request): Collection
    {
        $bulan = $this->bulan($request);
        $user = $request->user();

        return PenjadwalanPengguna::with(['pengguna', 'jadwal', 'status', 'kehadiran'])
            ->whereBetween('tanggal', [
                $bulan->copy()->startOfMonth()->toDateString(),
                $bulan->copy()->endOfMonth()->toDateString(),
            ])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('pengguna_id', $user->id))
            ->when($user->isAdmin() && $request->filled('q'), fn ($q) => $q->whereHas(
                'pengguna', fn ($p) => $p->where('nama', 'like', '%'.$request->query('q').'%')
            ))
            ->orderByDesc('tanggal')
            ->get();
    }

    private function bulan(Request $request): Carbon
    {
        try {
            return Carbon::createFromFormat('!Y-m', (string) $request->query('bulan', now()->format('Y-m')));
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }
}
