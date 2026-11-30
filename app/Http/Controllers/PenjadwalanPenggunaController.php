<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Pengguna;
use App\Models\PenjadwalanPengguna;
use App\Models\StatusJadwal;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenjadwalanPenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $dari = (string) $request->input('dari', today()->startOfMonth()->toDateString());
        $sampai = (string) $request->input('sampai', today()->endOfMonth()->toDateString());

        $penjadwalans = PenjadwalanPengguna::query()
            ->with(['pengguna.jabatan', 'jadwal', 'status', 'kehadiran'])
            ->whereBetween('tanggal', [$dari, $sampai])
            ->when($request->pengguna_id, fn ($q, $id) => $q->where('pengguna_id', $id))
            ->when($request->jadwal_id, fn ($q, $id) => $q->where('jadwal_id', $id))
            ->when($request->status_id, fn ($q, $id) => $q->where('status_id', $id))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('penjadwalan.index', $this->pilihan() + compact('penjadwalans', 'dari', 'sampai'));
    }

    public function create(): View
    {
        return view('penjadwalan.create', $this->pilihan());
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['pengguna_id' => (array) $request->input('pengguna_id', [])]);

        $data = $request->validate([
            'pengguna_id' => ['required', 'array', 'min:1'],
            'pengguna_id.*' => ['integer', 'exists:penggunas,id'],
            'jadwal_id' => ['required', 'exists:jadwals,id'],
            'status_id' => ['required', Rule::exists('status_jadwals', 'id')->whereNot('nama', 'Cuti')],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.after_or_equal' => 'Jadwal hanya dapat dibuat untuk hari ini atau tanggal mendatang.',
            'status_id.exists' => 'Cuti hanya dapat dicatat melalui menu Pengajuan Izin agar jatah cuti terpotong.',
        ]);

        $periode = CarbonPeriod::create($data['tanggal'], $data['tanggal_selesai'] ?? $data['tanggal']);

        if ($periode->count() > 31) {
            return back()->withInput()->withErrors([
                'tanggal_selesai' => 'Rentang tanggal maksimal 31 hari.',
            ]);
        }

        $dibuat = 0;
        $dilewati = 0;

        DB::transaction(function () use ($data, $periode, &$dibuat, &$dilewati): void {
            foreach ($data['pengguna_id'] as $penggunaId) {
                foreach ($periode as $tanggal) {
                    $sudahAda = PenjadwalanPengguna::query()
                        ->where('pengguna_id', $penggunaId)
                        ->whereDate('tanggal', $tanggal)
                        ->exists();

                    if ($sudahAda) {
                        $dilewati++;

                        continue;
                    }

                    PenjadwalanPengguna::query()->create([
                        'pengguna_id' => $penggunaId,
                        'jadwal_id' => $data['jadwal_id'],
                        'status_id' => $data['status_id'],
                        'tanggal' => $tanggal->toDateString(),
                        'catatan' => $data['catatan'] ?? null,
                    ]);
                    $dibuat++;
                }
            }
        });

        $pesan = "{$dibuat} jadwal berhasil ditugaskan.";
        if ($dilewati > 0) {
            $pesan .= " {$dilewati} dilewati karena karyawan sudah memiliki jadwal pada tanggal tersebut.";
        }

        return redirect()->route('penjadwalan.index')->with('success', $pesan);
    }

    public function edit(PenjadwalanPengguna $penjadwalan): View|RedirectResponse
    {
        $penjadwalan->load(['pengguna.jabatan', 'kehadiran', 'jadwal']);

        if ($penjadwalan->terkunci) {
            return redirect()->route('penjadwalan.index')->withErrors([
                'penjadwalan' => 'Jadwal ini terkunci karena karyawan sudah melakukan absensi.',
            ]);
        }

        return view('penjadwalan.edit', $this->pilihan() + compact('penjadwalan'));
    }

    public function update(Request $request, PenjadwalanPengguna $penjadwalan): RedirectResponse
    {
        $penjadwalan->loadMissing('kehadiran');

        if ($penjadwalan->terkunci) {
            return redirect()->route('penjadwalan.index')->withErrors([
                'penjadwalan' => 'Jadwal ini terkunci karena karyawan sudah melakukan absensi.',
            ]);
        }

        // Hari lampau tanpa absen: hanya boleh dicatat sebagai Izin, Sakit, atau Cuti.
        if ($penjadwalan->sudah_lewat) {
            $data = $request->validate([
                'status_id' => ['required', Rule::exists('status_jadwals', 'id')->whereIn('nama', ['Izin', 'Sakit'])],
                'catatan' => ['required', 'string', 'max:255'],
            ], [
                'status_id.exists' => 'Hari yang sudah lewat hanya dapat dicatat sebagai Izin atau Sakit. Cuti diajukan karyawan lewat menu pengajuan.',
                'catatan.required' => 'Tuliskan dasar perubahan (mis. nomor surat dokter).',
            ]);

            $penjadwalan->update($data);

            return redirect()->route('penjadwalan.index')
                ->with('success', 'Keterangan ketidakhadiran berhasil dicatat.');
        }

        $data = $request->validate([
            'jadwal_id' => ['required', 'exists:jadwals,id'],
            'status_id' => ['required', Rule::exists('status_jadwals', 'id')->whereNot('nama', 'Cuti')],
            'tanggal' => [
                'required',
                'date',
                'after_or_equal:today',
                Rule::unique('penjadwalan_penggunas', 'tanggal')
                    ->where('pengguna_id', $penjadwalan->pengguna_id)
                    ->ignore($penjadwalan->id),
            ],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.after_or_equal' => 'Tanggal jadwal tidak boleh dipindah ke hari yang sudah lewat.',
            'tanggal.unique' => 'Karyawan sudah memiliki jadwal pada tanggal tersebut.',
            'status_id.exists' => 'Cuti hanya dapat dicatat melalui menu Pengajuan Izin agar jatah cuti terpotong.',
        ]);

        $penjadwalan->update($data);

        return redirect()->route('penjadwalan.index')
            ->with('success', 'Penjadwalan berhasil diperbarui.');
    }

    public function destroy(PenjadwalanPengguna $penjadwalan): RedirectResponse
    {
        $penjadwalan->loadMissing('kehadiran');

        if (! $penjadwalan->bisa_dihapus) {
            return back()->withErrors([
                'penjadwalan' => 'Jadwal yang sudah diabsen atau sudah lewat tidak dapat dihapus agar riwayat tetap utuh.',
            ]);
        }

        $penjadwalan->delete();

        return redirect()->route('penjadwalan.index')
            ->with('success', 'Penjadwalan berhasil dihapus.');
    }

    public function saya(Request $request): View
    {
        $jadwalSaya = PenjadwalanPengguna::query()
            ->with(['jadwal', 'status', 'kehadiran'])
            ->where('pengguna_id', $request->user()->id)
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('id')
            ->paginate(10);

        return view('penjadwalan.saya', compact('jadwalSaya'));
    }

    /**
     * @return array<string, mixed>
     */
    private function pilihan(): array
    {
        return [
            'penggunas' => Pengguna::query()
                ->with('jabatan')
                ->where('aktif', true)
                ->karyawan()
                ->orderBy('nama')
                ->get(),
            'jadwals' => Jadwal::query()->orderBy('jam_masuk')->get(),
            'statuses' => StatusJadwal::query()->where('nama', '!=', 'Cuti')->orderBy('id')->get(),
        ];
    }
}
