<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogAktivitasMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
            return $response;
        }

        // Hindari spam pada aset statis, healthcheck, dan halaman log itu sendiri
        if ($request->is('up', 'favicon.ico', 'css/*', 'js/*', 'images/*', 'uploads/*', 'admin/log-aktivitas*')) {
            return $response;
        }

        // Hanya catat halaman yang benar-benar terbuka (bukan redirect/error 4xx aset)
        $status = $response->getStatusCode();
        if ($status >= 200 && $status < 300 && $request->user()) {
            ActivityLog::catat($request, 'Akses Halaman', $request->user());
        }

        return $response;
    }
}
