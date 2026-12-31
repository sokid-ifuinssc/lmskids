<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::query()
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->role))
            ->when($request->filled('aktivitas'), fn ($q) => $q->where('aktivitas', 'like', '%' . $request->aktivitas . '%'))
            ->when($request->filled('ip'), fn ($q) => $q->where('ip_address', 'like', '%' . $request->ip . '%'))
            ->when($request->filled('tanggal'), fn ($q) => $q->whereDate('created_at', $request->tanggal))
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = $request->q;
                $q->where(fn ($w) => $w
                    ->where('username', 'like', "%$s%")
                    ->orWhere('nama', 'like', "%$s%")
                    ->orWhere('aktivitas', 'like', "%$s%")
                    ->orWhere('url', 'like', "%$s%")
                    ->orWhere('referer', 'like', "%$s%")
                    ->orWhere('ip_address', 'like', "%$s%")
                    ->orWhere('browser', 'like', "%$s%")
                    ->orWhere('platform', 'like', "%$s%"));
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(30)->withQueryString();

        $today = ActivityLog::whereDate('created_at', today());
        $stats = [
            'hari_ini' => (clone $today)->count(),
            'user_unik' => (clone $today)->whereNotNull('user_id')->distinct('user_id')->count('user_id'),
            'ip_unik' => (clone $today)->whereNotNull('ip_address')->distinct('ip_address')->count('ip_address'),
            'gagal_login' => (clone $today)->where('aktivitas', 'Gagal Login')->count(),
        ];

        $aktivitasList = ActivityLog::select('aktivitas')
            ->distinct()
            ->orderBy('aktivitas')
            ->limit(50)
            ->pluck('aktivitas');

        return view('admin.log-aktivitas.index', compact('logs', 'stats', 'aktivitasList'));
    }

    public function clear(Request $request)
    {
        if ($request->input('scope') === 'all') {
            $deleted = ActivityLog::query()->delete();

            return back()->with('success', "Seluruh log aktivitas ($deleted baris) berhasil dibersihkan.");
        }

        $deleted = ActivityLog::where('created_at', '<', now()->subDays(30))->delete();

        return back()->with('success', "$deleted baris log lebih dari 30 hari berhasil dibersihkan.");
    }
}
