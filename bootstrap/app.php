<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 419 (token form kedaluwarsa, mis. halaman login dibiarkan lama terbuka atau dibuka dari tombol Back):
        // jangan tampilkan "Page Expired", kembalikan ke halaman sebelumnya dengan pesan yang jelas.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            $message = 'Sesi sudah kedaluwarsa, silakan coba lagi.';

            if ($request->routeIs('login.attempt', 'logout')) {
                return redirect()->route('login')->withErrors(['username' => $message])->onlyInput('username');
            }

            return redirect()->back()->withErrors(['session' => $message]);
        });
    })->create();
