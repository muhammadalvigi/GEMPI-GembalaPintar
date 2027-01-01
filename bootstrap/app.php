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
        // Tunnel (devtunnels/trycloudflare) meneruskan Host localhost, sehingga
        // URL absolut & redirect login menunjuk localhost dan sesi hilang.
        $middleware->web(append: [
            \App\Http\Middleware\ForceTunnelRootUrl::class,
        ]);
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);
        
        $middleware->redirectGuestsTo(function (Request $request) {
            // Arahkan ke login guru jika berada di URL guru
            if ($request->is('guru') || $request->is('guru/*')) {
                return route('login.guru', [], false); 
            }

            // Arahkan ke login ortu jika berada di URL ortu
            if ($request->is('ortu') || $request->is('ortu/*')) {
                return route('login.ortu', [], false); 
            }
            
            // Arahkan ke login admin sebagai default
            return route('login.admin', [], false); 
        });

    })
    ->withExceptions(function (Exceptions $exceptions) {
        
        $exceptions->render(function (TokenMismatchException $e, $request) {
            // Token CSRF tidak cocok saat login (mis. cookie sesi tidak
            // tersimpan lewat tunnel): kembali ke form dengan pesan jelas,
            // bukan halaman 419 yang tampak seperti login diam berputar.
            if ($request->is('login/admin', 'login-guru', 'login-ortu')) {
                return redirect($request->path() === 'login/admin' ? route('login.admin', [], false) : '/'.$request->path())
                    ->with('error', 'Sesi login kedaluwarsa atau cookie tidak tersimpan. Muat ulang halaman ini lalu coba lagi.');
            }

            if ($request->is('logout')) {
                // Bersihkan sesi secara paksa jika token kedaluwarsa, lalu arahkan ke beranda
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                
                return redirect()->route('home')->with('success', 'Sesi Anda telah berakhir.');
            }
        });

    })->create();