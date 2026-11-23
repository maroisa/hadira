<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Pengguna;
use App\Models\StatusJadwal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * OPSIONAL (ada di README, belum ada di desain): CRUD jadwal kerja
 * (Jam Normal, Jam Lembur, ...) oleh admin/manager.
 */
class JadwalController extends Controller
{
    public function index(): View
    {
        return view('admin.jadwal', [
            'jadwals' => Jadwal::withCount('penjadwalan')->orderBy('id')->get(),
            'penggunas' => Pengguna::where('aktif', true)->orderBy('nama')->get(),
            'statuses' => StatusJadwal::all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Jadwal::create($this->validasi($request));

        return back()->with('success', 'Jadwal berhasil dibuat.');
    }

    public function update(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $jadwal->update($this->validasi($request));

        return back()->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Jadwal $jadwal): RedirectResponse
    {
        if ($jadwal->penjadwalan()->exists()) {
            return back()->with('error', 'Jadwal masih dipakai karyawan, tidak bisa dihapus.');
        }

        $jadwal->delete();

        return back()->with('success', 'Jadwal berhasil dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_pulang' => ['required', 'date_format:H:i', 'after:jam_masuk'],
        ], [
            'jam_pulang.after' => 'Jam pulang harus setelah jam masuk.',
        ]);
    }
}
