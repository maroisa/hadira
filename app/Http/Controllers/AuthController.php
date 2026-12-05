<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View
    {
        return view('auth.login', [
            'bantuan' => $request->query('bantuan'),
        ]);
    }

    /**
     * Masuk dengan email dan kata sandi. Peran (admin/karyawan) ditentukan dari akun,
     * jadi pengguna tidak perlu memilih peran sebelum masuk.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $ingat = $request->boolean('remember') || $request->boolean('ingat');

        if (! Auth::attempt($request->only('email', 'password'), $ingat)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $pengguna = $request->user();
        $pengguna->loadMissing('jabatan');

        if (! $pengguna->aktif) {
            return $this->tolak($request, 'Akun Anda tidak aktif. Hubungi HR.');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function tolak(Request $request, string $pesan): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return back()->withErrors(['email' => $pesan])->onlyInput('email');
    }
}
