<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\PengajuanIzin;
use App\Models\PenjadwalanPengguna;
use App\Models\StatusJadwal;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengajuanIzinController extends Controller
{
    /**
     * Batas hari ke belakang untuk pengajuan sakit (surat dokter biasanya menyusul).
     */
    private const MUNDUR_SAKIT_HARI = 7;

    private const MAKS_HARI = 14;

    public function index(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', Rule::in([PengajuanIzin::MENUNGGU, PengajuanIzin::DISETUJUI, PengajuanIzin::DITOLAK])],
        ]);

        $status = (string) $request->input('status', PengajuanIzin::MENUNGGU);

        $pengajuans = PengajuanIzin::query()
            ->with(['pengguna.jabatan', 'pemroses'])
            ->where('status', $status)
            ->when(
                $status === PengajuanIzin::MENUNGGU,
                fn ($q) => $q->orderBy('tanggal_mulai')->orderBy('id'),
                fn ($q) => $q->orderByDesc('diproses_pada')->orderByDesc('id'),
            )
            ->paginate(10)
            ->withQueryString();

        $jumlah = PengajuanIzin::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('pengajuan.index', compact('pengajuans', 'status', 'jumlah'));
    }

    public function store(Request $request): RedirectResponse
    {
        $pengguna = $request->user();
        abort_if($pengguna->adalahAdmin(), 403, 'Pengajuan izin hanya untuk akun karyawan.');

        $batasSakit = today()->subDays(self::MUNDUR_SAKIT_HARI)->toDateString();

        $data = $request->validate([
            'jenis' => ['required', Rule::in(PengajuanIzin::JENIS)],
            'tanggal_mulai' => [
                'required',
                'date',
                $request->input('jenis') === 'Sakit'
                    ? 'after_or_equal:'.$batasSakit
                    : 'after_or_equal:today',
            ],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'max:150'],
        ], [
            'jenis.required' => 'Jenis pengajuan wajib dipilih.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.after_or_equal' => $request->input('jenis') === 'Sakit'
                ? 'Pengajuan sakit paling lama '.self::MUNDUR_SAKIT_HARI.' hari ke belakang.'
                : 'Izin dan cuti harus diajukan untuk hari ini atau tanggal mendatang.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'alasan.required' => 'Alasan pengajuan wajib diisi.',
        ]);

        $mulai = Carbon::parse($data['tanggal_mulai'])->startOfDay();
        $selesai = Carbon::parse($data['tanggal_selesai'] ?? $data['tanggal_mulai'])->startOfDay();
        $jumlahHari = PengajuanIzin::hitungHariKerja($mulai, $selesai);

        if ($jumlahHari === 0) {
            return $this->gagal('tanggal_mulai', 'Rentang tanggal hanya berisi akhir pekan. Pilih hari kerja.');
        }

        if ((int) $mulai->diffInDays($selesai) + 1 > self::MAKS_HARI) {
            return $this->gagal('tanggal_selesai', 'Satu pengajuan maksimal '.self::MAKS_HARI.' hari.');
        }

        if (! $mulai->isSameYear($selesai)) {
            return $this->gagal('tanggal_selesai', 'Pisahkan pengajuan yang melewati pergantian tahun.');
        }

        $sudahAbsen = PenjadwalanPengguna::query()
            ->where('pengguna_id', $pengguna->id)
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->has('kehadiran')
            ->exists();

        if ($sudahAbsen) {
            return $this->gagal('tanggal_mulai', 'Ada tanggal yang sudah memiliki absen masuk. Pengajuan tidak dapat dibuat.');
        }

        $bentrok = $pengguna->pengajuanIzin()
            ->beririsan($mulai->toDateString(), $selesai->toDateString())
            ->exists();

        $sudahTercatat = PenjadwalanPengguna::query()
            ->where('pengguna_id', $pengguna->id)
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->whereHas('status', fn ($q) => $q->whereIn('nama', PenjadwalanPengguna::STATUS_TIDAK_HADIR))
            ->exists();

        if ($bentrok || $sudahTercatat) {
            return $this->gagal('tanggal_mulai', 'Sudah ada pengajuan atau catatan izin/sakit/cuti pada tanggal tersebut.');
        }

        if ($data['jenis'] === 'Cuti') {
            $sisa = (int) config('absensi.jatah_cuti', 12)
                - $pengguna->cutiTerpakai($mulai->year)
                - $pengguna->cutiMenunggu($mulai->year);

            if ($jumlahHari > $sisa) {
                return $this->gagal('tanggal_selesai', "Sisa cuti kamu tinggal {$sisa} hari (termasuk yang masih menunggu).");
            }
        }

        $pengguna->pengajuanIzin()->create([
            'jenis' => $data['jenis'],
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'alasan' => trim($data['alasan']),
            'status' => PengajuanIzin::MENUNGGU,
        ]);

        return redirect()
            ->route('kehadiran.index', ['bulan' => $mulai->format('Y-m')])
            ->with('success', 'Pengajuan '.mb_strtolower($data['jenis']).' terkirim dan menunggu persetujuan admin.');
    }

    public function batal(Request $request, PengajuanIzin $pengajuan): RedirectResponse
    {
        abort_unless((int) $pengajuan->pengguna_id === (int) $request->user()->id, 403);

        if (! $pengajuan->masihMenunggu()) {
            return back()->withErrors(['pengajuan' => 'Pengajuan yang sudah diproses tidak dapat dibatalkan.']);
        }

        $pengajuan->delete();

        return back()->with('success', 'Pengajuan berhasil dibatalkan.');
    }

    public function setujui(Request $request, PengajuanIzin $pengajuan): RedirectResponse
    {
        $data = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:150'],
        ]);

        $dilewati = 0;

        $diproses = DB::transaction(function () use ($request, $data, $pengajuan, &$dilewati): bool {
            // Kunci baris supaya dua admin tidak menyetujui pengajuan yang sama bersamaan.
            $pengajuan = PengajuanIzin::query()->lockForUpdate()->findOrFail($pengajuan->id);

            if (! $pengajuan->masihMenunggu()) {
                return false;
            }

            $status = StatusJadwal::query()->firstOrCreate(['nama' => $pengajuan->jenis]);
            $jadwalBawaan = Jadwal::query()->orderBy('id')->value('id')
                ?? Jadwal::query()->create([
                    'nama' => 'Jam Normal',
                    'jam_masuk' => '08:00:00',
                    'jam_pulang' => '17:00:00',
                ])->id;

            /** @var CarbonPeriod $periode */
            $periode = $pengajuan->periode();

            foreach ($periode as $tanggal) {
                $jadwal = PenjadwalanPengguna::query()
                    ->with('kehadiran')
                    ->where('pengguna_id', $pengajuan->pengguna_id)
                    ->whereDate('tanggal', $tanggal)
                    ->first();

                if ($jadwal?->kehadiran !== null) {
                    $dilewati++;

                    continue;
                }

                if ($jadwal !== null) {
                    $jadwal->update(['status_id' => $status->id, 'catatan' => $pengajuan->alasan]);

                    continue;
                }

                // Akhir pekan tanpa jadwal tidak perlu dibuatkan catatan.
                if ($tanggal->isWeekend()) {
                    continue;
                }

                PenjadwalanPengguna::query()->create([
                    'pengguna_id' => $pengajuan->pengguna_id,
                    'jadwal_id' => $jadwalBawaan,
                    'status_id' => $status->id,
                    'tanggal' => $tanggal->toDateString(),
                    'catatan' => $pengajuan->alasan,
                ]);
            }

            $pengajuan->update([
                'status' => PengajuanIzin::DISETUJUI,
                'diproses_oleh' => $request->user()->id,
                'diproses_pada' => now(),
                'catatan_admin' => $data['catatan_admin'] ?? null,
            ]);

            return true;
        });

        if (! $diproses) {
            return back()->withErrors(['pengajuan' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }

        $pesan = 'Pengajuan '.mb_strtolower($pengajuan->jenis).' '.$pengajuan->pengguna()->value('nama').' disetujui.';
        if ($dilewati > 0) {
            $pesan .= " {$dilewati} hari dilewati karena sudah ada absen masuk.";
        }

        return back()->with('success', $pesan);
    }

    public function tolak(Request $request, PengajuanIzin $pengajuan): RedirectResponse
    {
        $data = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:150'],
        ]);

        if (! $pengajuan->masihMenunggu()) {
            return back()->withErrors(['pengajuan' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }

        $pengajuan->update([
            'status' => PengajuanIzin::DITOLAK,
            'diproses_oleh' => $request->user()->id,
            'diproses_pada' => now(),
            'catatan_admin' => $data['catatan_admin'] ?? null,
        ]);

        return back()->with('success', 'Pengajuan ditolak.');
    }

    private function gagal(string $kolom, string $pesan): RedirectResponse
    {
        return back()->withInput()->withErrors([$kolom => $pesan]);
    }
}
