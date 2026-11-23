<?php

namespace App\Http\Controllers;

use App\Models\PenjadwalanPengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * OPSIONAL: admin/manager meng-assign jadwal ke karyawan untuk rentang tanggal.
 * Status "Izin"/"Sakit" juga di-set lewat sini (status_id).
 */
class PenjadwalanController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pengguna_id' => ['required', 'exists:penggunas,id'],
            'jadwal_id' => ['required', 'exists:jadwals,id'],
            'status_id' => ['required', 'exists:status_jadwals,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'lewati_akhir_pekan' => ['nullable', 'boolean'],
        ]);

        $mulai = Carbon::parse($data['tanggal_mulai']);
        $selesai = Carbon::parse($data['tanggal_selesai'] ?? $data['tanggal_mulai']);

        DB::transaction(function () use ($data, $mulai, $selesai, $request) {
            for ($t = $mulai->copy(); $t->lte($selesai); $t->addDay()) {
                if ($request->boolean('lewati_akhir_pekan') && $t->isWeekend()) {
                    continue;
                }
                PenjadwalanPengguna::updateOrCreate(
                    ['pengguna_id' => $data['pengguna_id'], 'tanggal' => $t->toDateString()],
                    ['jadwal_id' => $data['jadwal_id'], 'status_id' => $data['status_id']],
                );
            }
        });

        return back()->with('success', 'Jadwal berhasil ditugaskan.');
    }
}
