<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use App\Models\Pengguna;
use App\Models\PenjadwalanPengguna;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KehadiranController extends Controller
{
    private const PER_HALAMAN = 8;

    /**
     * Hasil pemeriksaan sementara (tidak disimpan): WFO dengan GPS akurat tetapi di luar radius.
     */
    private const LOKASI_DI_LUAR = 'di_luar';

    public function index(Request $request): View
    {
        $adalahAdmin = $request->user()->adalahAdmin();

        [$data, $ringkasan, $bulan] = $this->susunData($request, $adalahAdmin);

        $tampil = [
            'riwayat' => $this->paginasi($data, $request),
            'ringkasan' => $ringkasan,
            'total' => $data->count(),
            'bulan' => $bulan->format('Y-m'),
            'bulanLabel' => $bulan->translatedFormat('F Y'),
            // Riwayat dan rekap berhenti di hari ini
            'periode' => '1 – '.$bulan->copy()->endOfMonth()->min(today())->translatedFormat('j F Y'),
            'status' => $request->input('status'),
        ];

        if (! $adalahAdmin) {
            // Notifikasi karyawan mengarah ke halaman ini: membukanya berarti notifikasi sudah dilihat
            NotifikasiController::tandai($request);

            $pengguna = $request->user();
            $tampil['pengajuans'] = $pengguna->pengajuanIzin()
                ->latest()
                ->limit(5)
                ->get();
            $tampil['sisaCuti'] = max(0, (int) config('absensi.jatah_cuti', 12) - $pengguna->cutiTerpakai(today()->year));
            $tampil['cutiMenunggu'] = $pengguna->cutiMenunggu(today()->year);

            return view('kehadiran.riwayat', $tampil);
        }

        $tampil['penggunas'] = Pengguna::query()
            ->karyawan()
            ->orderBy('nama')
            ->get();

        $tampil['penggunaTerpilih'] = $request->integer('pengguna_id') ?: null;

        return view('kehadiran.rekap', $tampil);
    }

    public function unduh(Request $request): StreamedResponse
    {
        $semua = $request->user()->adalahAdmin();
        [$data, , $bulan] = $this->susunData($request, $semua);

        return response()->streamDownload(function () use ($data, $semua): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $kepala = $semua
                ? ['Tanggal', 'ID Karyawan', 'Karyawan', 'Jam Masuk', 'Jam Pulang', 'Status', 'Keterangan']
                : ['Tanggal', 'Jam Masuk', 'Jam Pulang', 'Status', 'Keterangan'];
            fputcsv($out, $kepala, ',', '"', '\\');

            foreach ($data as $p) {
                $baris = [$p->tanggal->translatedFormat('l, d M Y')];
                if ($semua) {
                    $baris[] = $this->amankanCsv($p->pengguna->kode_karyawan);
                    $baris[] = $this->amankanCsv($p->pengguna->nama);
                }
                array_push(
                    $baris,
                    $p->kehadiran?->waktu_masuk?->format('H:i') ?? '—',
                    $p->kehadiran?->waktu_keluar?->format('H:i') ?? '—',
                    $this->amankanCsv($p->status_tampil),
                    $this->amankanCsv($p->keterangan),
                );
                fputcsv($out, $baris, ',', '"', '\\');
            }

            fclose($out);
        }, 'riwayat-kehadiran-'.$bulan->format('Y-m').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function masuk(Request $request, PenjadwalanPengguna $penjadwalan): RedirectResponse
    {
        abort_unless((int) $penjadwalan->pengguna_id === (int) $request->user()->id, 403);

        $data = $request->validate($this->aturanCatatan());

        $penjadwalan->loadMissing(['status', 'kehadiran', 'jadwal']);

        if (! $penjadwalan->tanggal->isToday()) {
            return back()->withErrors(['absen' => 'Absen hanya dapat dilakukan pada tanggal jadwal hari ini.']);
        }

        if (! str_starts_with($penjadwalan->status->nama, 'Hadir')) {
            return back()->withErrors([
                'absen' => "Status jadwal Anda hari ini \"{$penjadwalan->status->nama}\", sehingga tidak perlu absen.",
            ]);
        }

        if ($penjadwalan->kehadiran !== null) {
            return back()->withErrors(['absen' => 'Anda sudah melakukan absen masuk hari ini.']);
        }

        if (now()->format('H:i') >= substr((string) $penjadwalan->jadwal->jam_pulang, 0, 5)) {
            return back()->withErrors(['absen' => 'Jam kerja hari ini sudah berakhir, absen masuk ditutup. Hubungi admin bila ada kendala.']);
        }

        $diKantor = ! str_contains($penjadwalan->status->nama, 'rumah');
        $lokasi = $this->periksaLokasi($data, $diKantor);

        if ($lokasi['status'] === self::LOKASI_DI_LUAR) {
            return back()->withErrors(['absen' => $this->pesanDiLuarRadius($lokasi['jarak'])]);
        }

        Kehadiran::query()->create([
            'penjadwalan_pengguna_id' => $penjadwalan->id,
            'waktu_masuk' => now(),
            'lokasi_masuk' => $this->labelLokasi($diKantor),
            'lat_masuk' => $lokasi['lat'],
            'lng_masuk' => $lokasi['lng'],
            'akurasi_masuk' => $lokasi['akurasi'],
            'status_lokasi_masuk' => $lokasi['status'],
            'catatan' => ! empty($data['catatan']) ? $data['catatan'] : $this->labelLokasi($diKantor),
        ]);

        $penjadwalan->load('kehadiran');
        $pesan = 'Absen masuk berhasil dicatat pukul '.now()->format('H:i').' WIB.';
        if ($penjadwalan->terlambat) {
            $pesan .= ' Status tercatat terlambat.';
        }

        return $this->kembaliKeBeranda($pesan, $lokasi['status'], 'masuk');
    }

    public function keluar(Request $request, Kehadiran $kehadiran): RedirectResponse
    {
        $kehadiran->loadMissing(['penjadwalan.jadwal', 'penjadwalan.status']);

        abort_unless((int) $kehadiran->penjadwalan->pengguna_id === (int) $request->user()->id, 403);

        $data = $request->validate($this->aturanCatatan());

        if ($kehadiran->waktu_keluar !== null) {
            return back()->withErrors(['absen' => 'Anda sudah melakukan absen pulang hari ini.']);
        }

        // Absen pulang hanya di hari yang sama. Lewat dari itu tercatat "Tidak absen pulang".
        if (! $kehadiran->penjadwalan->tanggal->isToday()) {
            return back()->withErrors([
                'absen' => 'Batas absen pulang sudah lewat (hanya di hari yang sama). Catatan ditandai tidak absen pulang.',
            ]);
        }

        $diKantor = ! str_contains((string) $kehadiran->penjadwalan->status?->nama, 'rumah');
        $lokasi = $this->periksaLokasi($data, $diKantor);

        if ($lokasi['status'] === self::LOKASI_DI_LUAR) {
            return back()->withErrors(['absen' => $this->pesanDiLuarRadius($lokasi['jarak'])]);
        }

        $kehadiran->update([
            'waktu_keluar' => now(),
            'lokasi_keluar' => $this->labelLokasi($diKantor),
            'lat_keluar' => $lokasi['lat'],
            'lng_keluar' => $lokasi['lng'],
            'akurasi_keluar' => $lokasi['akurasi'],
            'status_lokasi_keluar' => $lokasi['status'],
            'catatan' => ! empty($data['catatan']) ? $data['catatan'] : $kehadiran->catatan,
        ]);

        $pesan = 'Absen pulang berhasil dicatat pukul '.now()->format('H:i').' WIB.';
        if (now()->format('H:i') < substr((string) $kehadiran->penjadwalan->jadwal->jam_pulang, 0, 5)) {
            $pesan .= ' Tercatat pulang sebelum jam kerja selesai.';
        }

        return $this->kembaliKeBeranda($pesan, $lokasi['status'], 'keluar');
    }

    /**
     * @return array{0: Collection<int, PenjadwalanPengguna>, 1: array<string, int>, 2: Carbon}
     */
    private function susunData(Request $request, bool $semua): array
    {
        $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
            'status' => ['nullable', 'in:hadir,terlambat,izin,sakit,cuti,tanpa-keterangan,terjadwal'],
            'pengguna_id' => ['nullable', 'integer'],
        ]);

        $bulanInput = $request->filled('bulan') ? (string) $request->input('bulan') : now()->format('Y-m');
        $bulan = Carbon::createFromFormat('!Y-m', $bulanInput);

        $semuaData = PenjadwalanPengguna::query()
            ->with(['pengguna.jabatan', 'jadwal', 'status', 'kehadiran'])
            ->whereBetween('tanggal', [
                $bulan->copy()->startOfMonth()->toDateString(),
                $bulan->copy()->endOfMonth()->toDateString(),
            ])
            // Riwayat dan rekap hanya berisi hari yang sudah terjadi. Jadwal mendatang ada di
            // Jadwal Saya (karyawan) dan Penjadwalan (admin), supaya datanya tidak tampil dobel.
            ->whereDate('tanggal', '<=', today())
            ->when(
                $semua,
                fn ($q) => $q->when($request->pengguna_id, fn ($w, $id) => $w->where('pengguna_id', $id)),
                fn ($q) => $q->where('pengguna_id', $request->user()->id),
            )
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $hitung = $semuaData->countBy(fn (PenjadwalanPengguna $p): string => Str::slug($p->status_tampil));
        $ringkasan = [
            'hadir' => $hitung->get('hadir', 0),
            'terlambat' => $hitung->get('terlambat', 0),
            'izin' => $hitung->get('izin', 0),
            'sakit' => $hitung->get('sakit', 0),
            'cuti' => $hitung->get('cuti', 0),
            'tanpa_keterangan' => $hitung->get('tanpa-keterangan', 0),
        ];

        $filter = $request->input('status');
        $data = $filter
            ? $semuaData->filter(fn (PenjadwalanPengguna $p): bool => Str::slug($p->status_tampil) === $filter)->values()
            : $semuaData;

        return [$data, $ringkasan, $bulan];
    }

    /**
     * @param  Collection<int, PenjadwalanPengguna>  $data
     */
    private function paginasi(Collection $data, Request $request): LengthAwarePaginator
    {
        $halaman = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $data->forPage($halaman, self::PER_HALAMAN)->values(),
            $data->count(),
            self::PER_HALAMAN,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()],
        );
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function aturanCatatan(): array
    {
        return [
            // Koordinat & akurasi dikirim browser (public/js/lokasi-absen.js) bila izin lokasi diberikan.
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'akurasi' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * WFO dikunci radius dari titik kantor; WFH hanya dicatat.
     * Jarak dihitung di server supaya tidak bergantung pada perhitungan browser.
     *
     * @param  array<string, mixed>  $data
     * @return array{status: string, lat: ?float, lng: ?float, akurasi: ?int, jarak: ?int}
     */
    private function periksaLokasi(array $data, bool $diKantor): array
    {
        $punyaKoordinat = isset($data['latitude'], $data['longitude']);
        $lat = $punyaKoordinat ? (float) $data['latitude'] : null;
        $lng = $punyaKoordinat ? (float) $data['longitude'] : null;
        $akurasi = isset($data['akurasi']) ? (int) round((float) $data['akurasi']) : null;

        $hasil = ['lat' => $lat, 'lng' => $lng, 'akurasi' => $akurasi, 'jarak' => null];

        if (! $diKantor) {
            return ['status' => Kehadiran::LOKASI_WFH] + $hasil;
        }

        $akurasiBaik = $akurasi !== null && $akurasi <= (int) config('absensi.batas_akurasi_meter', 100);

        if (! $punyaKoordinat || ! $akurasiBaik) {
            return ['status' => Kehadiran::LOKASI_TIDAK_TERVERIFIKASI] + $hasil;
        }

        $hasil['jarak'] = $this->jarakMeter($lat, $lng, (float) config('absensi.kantor_lat'), (float) config('absensi.kantor_lng'));

        return [
            'status' => $hasil['jarak'] <= (int) config('absensi.radius_meter', 50) ? Kehadiran::LOKASI_VALID : self::LOKASI_DI_LUAR,
        ] + $hasil;
    }

    /**
     * Jarak dua titik di permukaan bumi dalam meter (rumus Haversine).
     */
    private function jarakMeter(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $jariJariBumi = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return (int) round($jariJariBumi * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    private function pesanDiLuarRadius(?int $jarak): string
    {
        return 'Kamu berada ±'.number_format((int) $jarak, 0, ',', '.').' m dari kantor. Absen kerja di kantor maksimal '
            .config('absensi.radius_meter', 50).' m dari titik kantor.';
    }

    private function labelLokasi(bool $diKantor): string
    {
        return $diKantor ? (string) config('absensi.lokasi_kantor', 'Kantor Pusat') : 'Dari rumah';
    }

    /**
     * Kembali ke beranda dengan pesan sukses dan penanda jenis absen untuk animasi stempel di kartu hadir.
     *
     * @param  'masuk'|'keluar'  $jenisAbsen
     */
    private function kembaliKeBeranda(string $pesan, string $statusLokasi, string $jenisAbsen): RedirectResponse
    {
        $respons = redirect()->route('dashboard')
            ->with('success', $pesan)
            ->with('absen_tercatat', $jenisAbsen);

        if ($statusLokasi === Kehadiran::LOKASI_TIDAK_TERVERIFIKASI) {
            $respons->with('warning', 'Lokasi tidak terverifikasi (izin lokasi ditolak atau sinyal GPS lemah). Absen tetap tercatat dan akan ditinjau admin.');
        }

        return $respons;
    }

    private function amankanCsv(string $nilai): string
    {
        if (preg_match('/^[=+@\-\t\r]/', $nilai) === 1) {
            return "'".$nilai;
        }

        return $nilai;
    }
}
