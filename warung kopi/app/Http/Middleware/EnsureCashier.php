<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCashier
{
    /**
     * Halaman operasional harian: kasir dan admin pemilik warung.
     * Peran lain ditolak server.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(in_array($request->user()?->role, ['kasir', 'admin'], true), 403);

        return $next($request);
    }
}
