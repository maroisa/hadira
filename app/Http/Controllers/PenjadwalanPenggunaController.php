<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\PengajuanIzin;
use App\Models\Pengguna;
use App\Models\PenjadwalanPengguna;
use App\Models\StatusJadwal;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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

        // Bawaan: jadwal yang akan datang (hari ini + 30 hari). Hari yang sudah lewat ada di Rekap,
        // tetapi tetap bisa dibuka lewat saringan tanggal untuk mencatat izin/sakit yang terlambat.
        $dari = (string) $request->input('dari', today()->toDateString());
        $sampai = (string) $request->input('sampai', today()->addDays(30)->toDateString());

        $penjadwalans = PenjadwalanPengguna::query()
            ->with(['pengguna.jabatan', 'jadwal', 'status', 'kehadiran'])
            ->whereBetween('tanggal', [$dari, $sampai])
            ->when($request->pengguna_id, fn ($q, $id) => $q->where('pengguna_id', $id))
            ->when($request->jadwal_id, fn ($q, $id) => $q->where('jadwal_id', $id))
            ->when($request->status_id, fn ($q, $id) => $q->where('status_id', $id))
            ->orderBy('tanggal')
            ->orderBy('id')
            ->paginate(15)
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
            'lewati_akhir_pekan' => ['nullable', 'boolean'],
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
        $lewatiAkhirPekan = $request->boolean('lewati_akhir_pekan');

        DB::transaction(function () use ($data, $periode, $lewatiAkhirPekan, &$dibuat, &$dilewati): void {
            foreach ($data['pengguna_id'] as $penggunaId) {
                foreach ($periode as $tanggal) {
                    if ($lewatiAkhirPekan && $tanggal->isWeekend()) {
                        continue;
                    }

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

    /**
     * Jadwal karyawan ke depan (mulai besok, paling jauh 8 pekan), dikelompokkan per pekan.
     * Hari ini ada di beranda dan hari yang sudah lewat ada di riwayat, jadi tidak ditampilkan di sini.
     */
    public function saya(Request $request): View
    {
        $pengguna = $request->user();
        $mulai = today()->addDay();
        $batas = today()->addWeeks(8)->endOfWeek();

        $jadwalSaya = PenjadwalanPengguna::query()
            ->with(['jadwal', 'status', 'kehadiran'])
            ->where('pengguna_id', $pengguna->id)
            ->whereBetween('tanggal', [$mulai->toDateString(), $batas->toDateString()])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $pengajuanMenunggu = $pengguna->pengajuanIzin()
            ->beririsan($mulai->toDateString(), $batas->toDateString())
            ->where('status', PengajuanIzin::MENUNGGU)
            ->get();

        $shiftBerikutnya = $jadwalSaya->first(
            fn (PenjadwalanPengguna $p): bool => ! in_array($p->status->nama, PenjadwalanPengguna::STATUS_TIDAK_HADIR, true)
        );

        return view('penjadwalan.saya', [
            'pekan' => $this->susunPekan($jadwalSaya, $pengajuanMenunggu, $mulai),
            'shiftBerikutnya' => $shiftBerikutnya,
            // Shift yang paling sering dipakai: namanya tidak perlu diulang di tiap baris
            'shiftUmum' => $jadwalSaya->countBy('jadwal_id')->sortDesc()->keys()->first(),
            'kalender' => $this->susunKalender($jadwalSaya, $pengajuanMenunggu, $mulai),
        ]);
    }

    /**
     * Tanda tiap tanggal untuk kalender mini bulan pertama di halaman Jadwal Saya.
     *
     * @param  Collection<int, PenjadwalanPengguna>  $jadwalSaya
     * @param  Collection<int, PengajuanIzin>  $pengajuanMenunggu
     * @return array{bulan: Carbon, tanda: array<string, string>}
     */
    private function susunKalender(Collection $jadwalSaya, Collection $pengajuanMenunggu, Carbon $mulai): array
    {
        $tanda = [];

        foreach ($pengajuanMenunggu as $pengajuan) {
            foreach (CarbonPeriod::create($pengajuan->tanggal_mulai, $pengajuan->tanggal_selesai) as $hari) {
                $tanda[$hari->toDateString()] = 'menunggu';
            }
        }

        foreach ($jadwalSaya as $jadwal) {
            $tanda[$jadwal->tanggal->toDateString()] = match (true) {
                $jadwal->status->nama === 'Cuti' => 'cuti',
                in_array($jadwal->status->nama, PenjadwalanPengguna::STATUS_TIDAK_HADIR, true) => 'izin',
                $jadwal->status->nama === 'Hadir (dari rumah)' => 'wfh',
                default => 'kerja',
            };
        }

        return ['bulan' => $mulai->copy()->startOfMonth(), 'tanda' => $tanda];
    }

    /**
     * Susun hari demi hari dari besok sampai jadwal/pengajuan terakhir, dikelompokkan per pekan (Senin–Minggu).
     * Hari tanpa jadwal tetap ikut supaya jeda (libur) terlihat di rel.
     *
     * @param  Collection<int, PenjadwalanPengguna>  $jadwalSaya
     * @param  Collection<int, PengajuanIzin>  $pengajuanMenunggu
     * @return list<array{judul: string, rentang: string, ringkasan: array{kerja: int, tidak_hadir: int, menit: int, wfh: int}, hari: list<array{tanggal: Carbon, jadwal: ?PenjadwalanPengguna, menunggu: ?PengajuanIzin}>}>
     */
    private function susunPekan(Collection $jadwalSaya, Collection $pengajuanMenunggu, Carbon $mulai): array
    {
        $tanggalTerakhir = collect([
            $jadwalSaya->max('tanggal'),
            $pengajuanMenunggu->max('tanggal_selesai'),
        ])->filter()->max();

        if ($tanggalTerakhir === null) {
            return [];
        }

        $perTanggal = $jadwalSaya->keyBy(fn (PenjadwalanPengguna $p): string => $p->tanggal->toDateString());
        $pekan = [];

        foreach (CarbonPeriod::create($mulai, $tanggalTerakhir) as $hari) {
            $kunci = $hari->copy()->startOfWeek()->toDateString();

            $pekan[$kunci] ??= [
                'judul' => match (true) {
                    $hari->isSameWeek(today()) => 'Sisa pekan ini',
                    $hari->isSameWeek(today()->addWeek()) => 'Pekan depan',
                    default => 'Pekan '.$hari->isoWeek(),
                },
                'rentang' => $hari->translatedFormat('j M').' – '.$hari->copy()->endOfWeek()->translatedFormat('j M'),
                'ringkasan' => ['kerja' => 0, 'tidak_hadir' => 0, 'menit' => 0, 'wfh' => 0],
                'hari' => [],
            ];

            $jadwalHari = $perTanggal->get($hari->toDateString());
            if ($jadwalHari !== null) {
                if (in_array($jadwalHari->status->nama, PenjadwalanPengguna::STATUS_TIDAK_HADIR, true)) {
                    $pekan[$kunci]['ringkasan']['tidak_hadir']++;
                } else {
                    $pekan[$kunci]['ringkasan']['kerja']++;
                    $pekan[$kunci]['ringkasan']['menit'] += (int) Carbon::parse($jadwalHari->jadwal->jam_masuk)
                        ->diffInMinutes(Carbon::parse($jadwalHari->jadwal->jam_pulang));
                    if ($jadwalHari->status->nama === 'Hadir (dari rumah)') {
                        $pekan[$kunci]['ringkasan']['wfh']++;
                    }
                }
            }

            $pekan[$kunci]['hari'][] = [
                'tanggal' => $hari->copy(),
                'jadwal' => $jadwalHari,
                'menunggu' => $pengajuanMenunggu->first(
                    fn (PengajuanIzin $p): bool => $hari->between($p->tanggal_mulai, $p->tanggal_selesai)
                ),
            ];
        }

        return array_values($pekan);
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
