<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $table = 'activity_logs';

    protected $fillable = [
        'user_id', 'username', 'nama', 'role', 'aktivitas',
        'method', 'url', 'referer', 'ip_address',
        'perangkat', 'browser', 'platform', 'user_agent', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Parse ringan User-Agent tanpa dependensi tambahan. */
    public static function parseUserAgent(?string $ua): array
    {
        $ua = (string) $ua;
        if ($ua === '') {
            return ['perangkat' => 'Tidak Diketahui', 'browser' => '-', 'platform' => '-'];
        }

        $perangkat = 'Desktop';
        if (preg_match('/bot|crawl|spider|slurp|curl|wget|postman/i', $ua)) {
            $perangkat = 'Bot / Tool';
        } elseif (preg_match('/ipad|tablet|playbook|silk/i', $ua)) {
            $perangkat = 'Tablet';
        } elseif (preg_match('/mobile|iphone|ipod|android.*mobile|windows phone|blackberry/i', $ua)) {
            $perangkat = 'HP';
        } elseif (preg_match('/android/i', $ua)) {
            $perangkat = 'Tablet';
        }

        $platform = 'Lainnya';
        if (preg_match('/windows nt 10/i', $ua)) {
            $platform = 'Windows 10/11';
        } elseif (preg_match('/windows/i', $ua)) {
            $platform = 'Windows';
        } elseif (preg_match('/android/i', $ua)) {
            $platform = 'Android';
        } elseif (preg_match('/iphone|ipad|ipod/i', $ua)) {
            $platform = 'iOS';
        } elseif (preg_match('/mac os x|macintosh/i', $ua)) {
            $platform = 'macOS';
        } elseif (preg_match('/linux/i', $ua)) {
            $platform = 'Linux';
        }

        $browser = 'Lainnya';
        if (preg_match('/edg\//i', $ua)) {
            $browser = 'Edge';
        } elseif (preg_match('/opr\/|opera/i', $ua)) {
            $browser = 'Opera';
        } elseif (preg_match('/samsungbrowser/i', $ua)) {
            $browser = 'Samsung Browser';
        } elseif (preg_match('/chrome|crios/i', $ua)) {
            $browser = 'Chrome';
        } elseif (preg_match('/firefox|fxios/i', $ua)) {
            $browser = 'Firefox';
        } elseif (preg_match('/safari/i', $ua)) {
            $browser = 'Safari';
        } elseif (preg_match('/curl/i', $ua)) {
            $browser = 'cURL';
        }

        return [
            'perangkat' => $perangkat,
            'browser' => $browser,
            'platform' => $platform,
        ];
    }

    /** Catat aktivitas dengan aman (tidak pernah menggagalkan alur utama). */
    public static function catat(Request $request, string $aktivitas, ?User $user = null, ?string $customUsername = null): void
    {
        try {
            $actor = $user ?? $request->user();
            $ua = $request->userAgent();
            $parsed = self::parseUserAgent($ua);

            $role = 'guest';
            if ($actor) {
                $role = $actor->isAdmin()
                    ? 'admin'
                    : ($actor->isPesertaUmum() ? 'umum' : 'mahasiswa');
            }

            static::create([
                'user_id' => $actor?->id,
                'username' => mb_substr((string) ($actor?->username ?? $customUsername ?? ''), 0, 60) ?: null,
                'nama' => $actor?->name,
                'role' => $role,
                'aktivitas' => mb_substr($aktivitas, 0, 80),
                'method' => mb_substr($request->method(), 0, 10),
                'url' => mb_substr($request->fullUrl(), 0, 500),
                'referer' => $request->headers->get('referer')
                    ? mb_substr((string) $request->headers->get('referer'), 0, 500)
                    : null,
                'ip_address' => $request->ip(),
                'perangkat' => $parsed['perangkat'],
                'browser' => $parsed['browser'],
                'platform' => $parsed['platform'],
                'user_agent' => $ua ? mb_substr($ua, 0, 2000) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Jangan sampai error logging mengganggu ujian/login.
        }
    }
}
