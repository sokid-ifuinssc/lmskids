<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        if ($user && $user->isMahasiswa() && ! $user->is_active && ! $request->session()->has('impersonator_id')) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('warning', 'Akun Anda belum aktif atau dinonaktifkan oleh Admin.');
        }

        if (! $user || $user->role !== $role) {
            return redirect()->route($user?->isAdmin() ? 'admin.dashboard' : 'mhs.dashboard')
                ->with('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        }

        return $next($request);
    }
}
