<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Memastikan pengguna yang sedang login memiliki salah satu peran (role) yang diizinkan.
     *
     * @param  string  ...$roles  Daftar peran yang diizinkan (direktur, admin, marketing)
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Akses ditolak: akun Anda (' . $user->jabatan . ' — ' . $user->roleLabel() . ') tidak memiliki hak akses untuk fitur ini.');
        }

        return $next($request);
    }
}
