<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Hak akses per peran: pelanggan tidak bisa membuka panel kasir atau admin. Kasir dan barista punya panel sendiri. Admin boleh membuka keduanya. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (! $user || $user->is_active === false) {
            foreach (ResolveActiveGuard::GUARDS as $g) Auth::guard($g)->logout();
            return redirect()->route('login')->with('flash', 'Masuk dulu untuk membuka halaman itu.');
        }
        if (! in_array($user->accessRole(), $roles, true)) {
            if ($request->expectsJson()) abort(403);
            return redirect()->route($user->homeRoute())->with('flash', 'Halaman itu tidak untuk akun ' . mb_strtolower($user->roleLabel()) . '.');
        }
        return $next($request);
    }
}
