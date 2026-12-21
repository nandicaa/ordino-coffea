<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Akun admin/kasir baru wajib mengganti kata sandi sementara saat masuk pertama. */
class ForcePasswordChange
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && ! empty($u->must_change_password) && ! $request->routeIs('password.change', 'password.change.save', 'logout')) {
            return redirect()->route('password.change');
        }
        if ($u && $u->is_active === false) {
            foreach (ResolveActiveGuard::GUARDS as $g) Auth::guard($g)->logout();
            return redirect()->route('login')->with('flash', 'Akun ini sudah dinonaktifkan. Hubungi admin kedai.');
        }
        return $next($request);
    }
}
