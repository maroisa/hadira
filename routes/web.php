<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\PenjadwalanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RiwayatController;
use Illuminate\Support\Facades\Route;

Route::name('hadira.')->group(function () {

    // ---------- Belum login ----------
    Route::middleware('guest')->group(function () {
        Route::get('/', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

    // ---------- Karyawan: /karyawan/... (nama route hadira.employee.*) ----------
    Route::middleware(['auth', 'role:karyawan'])->prefix('karyawan')->name('employee.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'karyawan'])->name('home');
        Route::post('absen/masuk', [AbsensiController::class, 'masuk'])->name('absen.masuk');
        Route::post('absen/pulang', [AbsensiController::class, 'pulang'])->name('absen.pulang');

        Route::get('riwayat', [RiwayatController::class, 'index'])->name('history');
        Route::get('riwayat/unduh', [RiwayatController::class, 'unduh'])->name('history.export');
        Route::get('profil', [ProfilController::class, 'show'])->name('profile');
        Route::put('profil', [ProfilController::class, 'update'])->name('profile.update');
        Route::put('profil/password', [ProfilController::class, 'updatePassword'])->name('profile.password');
    });

    // ---------- Admin & manager: /admin/... (nama route hadira.admin.*) ----------
    Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'admin'])->name('home');

        Route::get('karyawan', [KaryawanController::class, 'index'])->name('employees');
        Route::get('karyawan/ekspor', [KaryawanController::class, 'ekspor'])->name('employees.export');
        Route::post('karyawan', [KaryawanController::class, 'store'])->name('employees.store');
        Route::put('karyawan/{pengguna}', [KaryawanController::class, 'update'])->name('employees.update');
        Route::delete('karyawan/{pengguna}', [KaryawanController::class, 'destroy'])->name('employees.destroy');

        Route::get('riwayat', [RiwayatController::class, 'index'])->name('history');
        Route::get('riwayat/unduh', [RiwayatController::class, 'unduh'])->name('history.export');
        Route::get('profil', [ProfilController::class, 'show'])->name('profile');
        Route::put('profil', [ProfilController::class, 'update'])->name('profile.update');
        Route::put('profil/password', [ProfilController::class, 'updatePassword'])->name('profile.password');

        // opsional
        Route::get('jadwal', [JadwalController::class, 'index'])->name('schedules');
        Route::post('jadwal', [JadwalController::class, 'store'])->name('schedules.store');
        Route::put('jadwal/{jadwal}', [JadwalController::class, 'update'])->name('schedules.update');
        Route::delete('jadwal/{jadwal}', [JadwalController::class, 'destroy'])->name('schedules.destroy');
        Route::post('penjadwalan', [PenjadwalanController::class, 'store'])->name('assignments.store');
    });
});
