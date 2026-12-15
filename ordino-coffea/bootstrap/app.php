<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => \App\Http\Middleware\EnsureRole::class]);
        $middleware->web(append: [
            \App\Http\Middleware\ResolveActiveGuard::class,
            \App\Http\Middleware\ForcePasswordChange::class,
        ]);
        $middleware->validateCsrfTokens(except: ['midtrans/notification']);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn ($r) => route($r->user()->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpException $e, Request $r) {
            if ($e->getStatusCode() === 419 && ! $r->expectsJson()) {
                $target = $r->is('masuk', 'daftar') ? url()->current() : url()->previous();
                return redirect($target)
                    ->withInput($r->except('password', 'password_confirmation', '_token'))
                    ->withErrors(['email' => 'Sesi halaman sudah kedaluwarsa. Halaman sudah disegarkan, silakan coba lagi.']);
            }
        });
    })->create();
