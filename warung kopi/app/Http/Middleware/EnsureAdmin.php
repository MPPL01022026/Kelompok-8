<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /**
     * Halaman khusus admin (pemilik): kelola menu dan laporan penjualan.
     * Kasir yang membuka URL langsung ditolak server, bukan hanya disembunyikan di navigasi.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Halaman ini hanya untuk admin warung.');

        return $next($request);
    }
}
