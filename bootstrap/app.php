<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request; 
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Di belakang proxy HTTPS Railway, agar URL & cookie terbaca https.
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);
        
        $middleware->redirectGuestsTo(function (Request $request) {
            // Arahkan ke login guru jika berada di URL guru
            if ($request->is('guru') || $request->is('guru/*')) {
                return route('login.guru'); 
            }

            // Arahkan ke login ortu jika berada di URL ortu
            if ($request->is('ortu') || $request->is('ortu/*')) {
                return route('login.ortu'); 
            }
            
            // Arahkan ke login admin sebagai default
            return route('login.admin'); 
        });

    })
    ->withExceptions(function (Exceptions $exceptions) {
        
        $exceptions->render(function (TokenMismatchException $e, $request) {
            if ($request->is('logout')) {
                // Bersihkan sesi secara paksa jika token kedaluwarsa, lalu arahkan ke beranda
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                
                return redirect()->route('home')->with('success', 'Sesi Anda telah berakhir.');
            }
        });

    })->create();