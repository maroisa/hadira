<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Halaman "Kelola Karyawan" (khusus admin/manager). */
class KaryawanController extends Controller
{
    /** Kartu statistik + tabel dengan pencarian, filter, dan pagination (6 per halaman). */
    public function index(Request $request): View
    {
        $karyawan = $this->query($request)->paginate(6)->withQueryString();

        return view('admin.karyawan', [
            'user' => $request->user(),
            'karyawan' => $karyawan,
            'total' => Pengguna::count(),
            'aktif' => Pengguna::where('aktif', true)->count(),
            'nonaktif' => Pengguna::where('aktif', false)->count(),
            'jabatans' => Jabatan::orderBy('id')->get(),
            'q' => $request->query('q'),
            'filterStatus' => $request->query('status'),
            'filterJabatan' => $request->query('jabatan'),
        ]);
    }

    /** Tombol "Tambah karyawan". */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->aturan(), $this->pesan()) + ['aktif' => $request->boolean('aktif', true)];

        Pengguna::create($data);

        return back()->with('success', 'Karyawan baru berhasil ditambahkan.');
    }

    /** Ikon edit di baris tabel. Kata sandi opsional (kosong = tidak diubah). */
    public function update(Request $request, Pengguna $pengguna): RedirectResponse
    {
        $aturan = $this->aturan($pengguna);
        $aturan['password'][0] = 'nullable';

        $data = $request->validate($aturan, $this->pesan());
        $data['aktif'] = $request->boolean('aktif');

        // admin tidak boleh menonaktifkan akunnya sendiri
        if ($pengguna->is($request->user())) {
            $data['aktif'] = true;
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $pengguna->update($data);

        return back()->with('success', 'Data karyawan berhasil diperbarui.');
    }

    /** Menu "..." -> Hapus. Akun yang sudah punya riwayat tidak dihapus, cukup dinonaktifkan. */
    public function destroy(Request $request, Pengguna $pengguna): RedirectResponse
    {
        if ($pengguna->is($request->user())) {
            return back()->with('error', 'Kamu tidak bisa menghapus akunmu sendiri.');
        }

        if ($pengguna->penjadwalan()->exists()) {
            return back()->with('error', 'Karyawan ini sudah punya riwayat absensi. Nonaktifkan saja akunnya.');
        }

        $pengguna->delete();

        return back()->with('success', 'Karyawan berhasil dihapus.');
    }

    /** Tombol "Ekspor" -> CSV, mengikuti filter yang sedang aktif. */
    public function ekspor(Request $request): StreamedResponse
    {
        $data = $this->query($request)->get();

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Nama', 'Email', 'Telepon', 'Jabatan', 'Status']);
            foreach ($data as $p) {
                fputcsv($out, [$p->kode, $p->nama, $p->email, $p->telepon, $p->jabatan->nama, $p->aktif ? 'Aktif' : 'Nonaktif']);
            }
            fclose($out);
        }, 'karyawan-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function query(Request $request)
    {
        return Pengguna::with('jabatan')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('nama', 'like', '%'.$request->query('q').'%')
                ->orWhere('email', 'like', '%'.$request->query('q').'%')))
            ->when($request->query('status') === 'aktif', fn ($q) => $q->where('aktif', true))
            ->when($request->query('status') === 'nonaktif', fn ($q) => $q->where('aktif', false))
            ->when($request->filled('jabatan'), fn ($q) => $q->where('jabatan_id', $request->query('jabatan')))
            ->orderBy('nama');
    }

    private function aturan(?Pengguna $pengguna = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('penggunas', 'email')->ignore($pengguna)],
            'telepon' => ['required', 'string', 'max:16', 'regex:/^[0-9+\-\s]+$/'],
            'jabatan_id' => ['required', 'exists:jabatans,id'],
            'password' => ['required', Password::min(8)],
        ];
    }

    private function pesan(): array
    {
        return [
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah dipakai karyawan lain.',
            'telepon.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, + dan -.',
            'jabatan_id.required' => 'Jabatan wajib dipilih.',
            'password.required' => 'Kata sandi wajib diisi.',
        ];
    }
}
