<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Dipakai bersama oleh karyawan dan admin (route /karyawan/profil dan /admin/profil). */
class ProfilController extends Controller
{
    public function show(Request $request): View
    {
        return view('shared.profil', [
            'user' => $request->user()->load('jabatan'),
        ]);
    }

    /** Tombol "Simpan perubahan". Email & ID karyawan read-only (dikelola HR). */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'telepon' => ['required', 'string', 'max:16', 'regex:/^[0-9+\-\s]+$/'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'telepon.required' => 'Nomor telepon wajib diisi.',
            'telepon.max' => 'Nomor telepon maksimal 16 karakter.',
            'telepon.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, + dan -.',
        ]);

        $request->user()->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    /** Tombol "Ubah kata sandi". */
    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
        ], [
            'password_lama.current_password' => 'Kata sandi lama tidak sesuai.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $request->user()->update(['password' => $request->password]);

        return back()->with('success', 'Kata sandi berhasil diubah.');
    }
}
