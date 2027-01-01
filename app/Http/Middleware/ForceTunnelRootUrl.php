<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tunnel pengembangan (VS Code Dev Tunnels / Cloudflare Tunnel) meneruskan
 * request ke artisan serve dengan Host "localhost:8000", sehingga route(),
 * asset(), dan redirect() menghasilkan URL absolut http://localhost:8000/...
 * Akibatnya setelah login sukses browser diarahkan ke localhost — cookie
 * sesi milik domain tunnel tidak ikut terkirim, pengguna dianggap tamu, dan
 * dikembalikan ke halaman login tanpa pesan error.
 *
 * Middleware ini membaca Origin/Referer: bila halaman yang meminta berasal
 * dari domain tunnel yang dikenal sedangkan Host request adalah localhost,
 * root URL dipaksa mengikuti origin tunnel agar semua URL absolut yang
 * dihasilkan aplikasi tetap berada di domain tunnel.
 */
class ForceTunnelRootUrl
{
    /** Akhiran host tunnel yang dipercaya. */
    private const TUNNEL_SUFFIXES = [
        '.devtunnels.ms',
        '.trycloudflare.com',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->getHost(), ['localhost', '127.0.0.1'], true)) {
            $origin = $request->headers->get('Origin') ?: $request->headers->get('Referer');
            $host = $origin ? parse_url($origin, PHP_URL_HOST) : null;

            if ($host && $this->isTunnelHost($host)) {
                URL::forceRootUrl('https://'.$host);
                URL::forceScheme('https');
            }
        }

        return $next($request);
    }

    private function isTunnelHost(string $host): bool
    {
        foreach (self::TUNNEL_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }

        return false;
    }
}
