<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $penggunas = $this->kueriFilter($request)
            ->withCount(['penjadwalan', 'pengajuanIzin'])
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $statistik = [
            'total' => Pengguna::query()->karyawan()->count(),
            'aktif' => Pengguna::query()->karyawan()->where('aktif', true)->count(),
            'nonaktif' => Pengguna::query()->karyawan()->where('aktif', false)->count(),
        ];

        $departemens = Pengguna::query()
            ->karyawan()
            ->whereNotNull('departemen')
            ->where('departemen', '!=', '')
            ->distinct()
            ->orderBy('departemen')
            ->pluck('departemen');

        $konfirmasiHapus = $request->filled('hapus')
            ? Pengguna::query()->karyawan()->with('jabatan')->find($request->integer('hapus'))
            : null;

        return view('pengguna.index', compact(
            'penggunas',
            'statistik',
            'departemens',
            'konfirmasiHapus',
        ));
    }

    public function show(Pengguna $pengguna): View
    {
        $this->pastikanKaryawan($pengguna);

        $pengguna->load('jabatan')->loadCount('penjadwalan');

        $riwayatTerbaru = $pengguna->penjadwalan()
            ->with(['jadwal', 'status', 'kehadiran'])
            ->whereDate('tanggal', '<=', today())
            ->orderByDesc('tanggal')
            ->limit(5)
            ->get();

        return view('pengguna.show', compact('pengguna', 'riwayatTerbaru'));
    }

    public function create(): View
    {
        $departemens = $this->daftarDepartemen();

        return view('pengguna.create', compact('departemens'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->aturan());

        $data['password'] = Hash::make($data['password']);
        $data['aktif'] = $request->boolean('aktif', true);
        // Admin hanya dapat membuat akun karyawan. Akun admin/manager dibuat lewat seeder atau database.
        $data['jabatan_id'] = $this->idJabatanKaryawan();

        Pengguna::query()->create($data);

        return redirect()->route('pengguna.index')
            ->with('success', 'Karyawan baru berhasil ditambahkan.');
    }

    public function edit(Pengguna $pengguna): View
    {
        $this->pastikanKaryawan($pengguna);

        $pengguna->load('jabatan');
        $departemens = $this->daftarDepartemen();

        return view('pengguna.edit', compact('pengguna', 'departemens'));
    }

    public function update(Request $request, Pengguna $pengguna): RedirectResponse
    {
        $this->pastikanKaryawan($pengguna);

        $data = $request->validate($this->aturan($pengguna));

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        $data['aktif'] = $request->boolean('aktif');

        $pengguna->update($data);

        return redirect()->route('pengguna.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(Pengguna $pengguna): RedirectResponse
    {
        $this->pastikanKaryawan($pengguna);

        if ($pengguna->penjadwalan()->exists() || $pengguna->pengajuanIzin()->exists()) {
            return back()->withErrors([
                'pengguna' => 'Karyawan sudah memiliki riwayat jadwal/kehadiran. Nonaktifkan akunnya agar riwayat tetap terjaga.',
            ]);
        }

        $pengguna->delete();

        return redirect()->route('pengguna.index')
            ->with('success', 'Data karyawan berhasil dihapus.');
    }

    public function ekspor(Request $request): StreamedResponse
    {
        $daftar = $this->kueriFilter($request)
            ->orderBy('nama')
            ->orderBy('id')
            ->get();

        return response()->streamDownload(function () use ($daftar): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['ID Karyawan', 'Nama', 'Email', 'Telepon', 'Departemen', 'Jabatan', 'Status'], ',', '"', '\\');

            foreach ($daftar as $p) {
                fputcsv($out, [
                    $p->kode_karyawan,
                    $this->amankanCsv($p->nama),
                    $this->amankanCsv($p->email),
                    $this->amankanCsv($p->telepon),
                    $this->amankanCsv($p->label_departemen),
                    $this->amankanCsv($p->label_posisi),
                    $p->aktif ? 'Aktif' : 'Nonaktif',
                ], ',', '"', '\\');
            }

            fclose($out);
        }, 'hadira-karyawan.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return Builder<Pengguna>
     */
    private function kueriFilter(Request $request): Builder
    {
        return Pengguna::query()
            ->karyawan()
            ->with('jabatan')
            ->when($request->q, fn (Builder $query, string $cari): Builder => $query->where(
                fn (Builder $w): Builder => $w
                    ->where('nama', 'like', "%{$cari}%")
                    ->orWhere('email', 'like', "%{$cari}%")
            ))
            ->when($request->departemen, fn (Builder $query, string $dept): Builder => $query->where('departemen', $dept))
            ->when($request->filled('aktif') && $request->input('aktif') !== '', fn (Builder $query): Builder => $query->where('aktif', $request->boolean('aktif')));
    }

    /**
     * @return array<int, string>
     */
    private function daftarDepartemen(): array
    {
        $bawaan = ['Produk & Desain', 'Teknologi', 'Sumber Daya Manusia', 'Pemasaran', 'Keuangan', 'Operasional'];
        $tersimpan = Pengguna::query()
            ->whereNotNull('departemen')
            ->where('departemen', '!=', '')
            ->distinct()
            ->pluck('departemen')
            ->all();

        return array_values(array_unique([...$bawaan, ...$tersimpan]));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function aturan(?Pengguna $pengguna = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('penggunas', 'email')->ignore($pengguna?->id)],
            'telepon' => ['required', 'string', 'max:16', 'regex:/^[0-9+\-\s]+$/'],
            'departemen' => ['nullable', 'string', 'max:80'],
            'posisi' => ['nullable', 'string', 'max:80'],
            'password' => $pengguna !== null
                ? ['nullable', 'string', 'min:8', 'confirmed']
                : ['required', 'string', 'min:8', 'confirmed'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Halaman Kelola Karyawan hanya untuk akun berperan karyawan.
     */
    private function pastikanKaryawan(Pengguna $pengguna): void
    {
        abort_if($pengguna->adalahAdmin(), 404);
    }

    private function idJabatanKaryawan(): int
    {
        return (int) Jabatan::query()->firstOrCreate(['nama' => 'karyawan'])->id;
    }

    private function amankanCsv(string $nilai): string
    {
        if (preg_match('/^[=+@\-\t\r]/', $nilai) === 1) {
            return "'".$nilai;
        }

        return $nilai;
    }
}
