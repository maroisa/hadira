<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;

class NotifikasiController extends Controller
{
    /**
     * Nama cookie berisi waktu (unix) terakhir pengguna melihat notifikasinya.
     */
    public const COOKIE_DILIHAT = 'notif_dilihat';

    /**
     * Dipanggil saat lonceng dibuka (public/js/notifikasi.js): titik "baru" di lonceng hilang.
     */
    public function tandaiDibaca(Request $request): Response
    {
        self::tandai($request);

        return response()->noContent();
    }

    /**
     * Simpan waktu lihat di cookie (bertahan setelah keluar-masuk) dan di request ini,
     * supaya halaman yang sedang dirender langsung menganggap notifikasi sudah dilihat.
     */
    public static function tandai(Request $request): void
    {
        $sekarang = now()->timestamp;
        $request->attributes->set(self::COOKIE_DILIHAT, $sekarang);
        Cookie::queue(self::COOKIE_DILIHAT, (string) $sekarang, 60 * 24 * 30);
    }

    public static function terakhirDilihat(Request $request): int
    {
        return (int) ($request->attributes->get(self::COOKIE_DILIHAT) ?? $request->cookie(self::COOKIE_DILIHAT, 0));
    }
}
