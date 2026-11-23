<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemakaian di route: ->middleware('role:admin') atau ->middleware('role:karyawan')
 * Pengguna dengan peran yang salah diarahkan ke dashboard miliknya sendiri.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        $user->loadMissing('jabatan');

        $adalahAdmin = $user->isAdmin();

        if (($role === 'admin') !== $adalahAdmin) {
            return redirect()->route($adalahAdmin ? 'hadira.admin.home' : 'hadira.employee.home');
        }

        return $next($request);
    }
}
