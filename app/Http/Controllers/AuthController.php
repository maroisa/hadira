<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'peran' => ['required', 'in:karyawan,admin'], // tab "Karyawan" / "Admin" di halaman login
        ], [
            'email.required' => 'Email kantor wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $gagal = ValidationException::withMessages([
            'email' => 'Email atau kata sandi tidak sesuai, atau akun tidak aktif.',
        ]);

        // hanya akun aktif yang boleh login
        $berhasil = Auth::attempt(
            ['email' => $data['email'], 'password' => $data['password'], 'aktif' => true],
            $request->boolean('ingat')
        );

        if (! $berhasil) {
            throw $gagal;
        }

        $user = Auth::user()->load('jabatan');

        // tab yang dipilih harus cocok dengan peran akun
        if (($data['peran'] === 'admin') !== $user->isAdmin()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => $data['peran'] === 'admin'
                    ? 'Akun ini bukan akun Admin. Pilih tab Karyawan.'
                    : 'Akun ini akun Admin. Pilih tab Admin.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->route($user->isAdmin() ? 'hadira.admin.home' : 'hadira.employee.home');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('hadira.login');
    }
}
