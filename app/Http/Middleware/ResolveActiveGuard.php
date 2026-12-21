<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Menentukan guard aktif (admin, cashier, atau customer) sehingga auth()->user() otomatis sesuai akun yang sedang masuk. */
class ResolveActiveGuard
{
    public const GUARDS = ['admin', 'cashier', 'customer'];

    public function handle(Request $request, Closure $next)
    {
        foreach (self::GUARDS as $guard) {
            if (Auth::guard($guard)->check()) {
                Auth::shouldUse($guard);
                break;
            }
        }
        return $next($request);
    }
}
