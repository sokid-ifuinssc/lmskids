<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Akun Anda Telah Aktif</title>
</head>
<body style="font-family: 'Segoe UI', Arial, sans-serif; background: #f4f9f6; margin: 0; padding: 24px; color: #1e293b;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; border-top: 4px solid #2f6f4f; padding: 28px;">
        <h2 style="margin: 0 0 10px; color: #166534; font-size: 20px;">Akun Anda Sudah Divalidasi &amp; Aktif</h2>
        <p style="margin: 0 0 14px; font-size: 14px; line-height: 1.6; color: #475569;">
            Halo <strong>{{ $user->name }}</strong>,<br>
            Admin telah memvalidasi dan mengaktifkan akun Anda di <strong>LMS Kids</strong>.
        </p>

        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px; font-size: 13px; line-height: 1.7; color: #14532d;">
            <div><strong>Username (NIK):</strong> {{ $user->nik ?? $user->username }}</div>
            <div><strong>Password:</strong> Nomor HP yang Anda daftarkan</div>
            @if($user->relationLoaded('kategoriLatihan') && $user->kategoriLatihan->isNotEmpty())
                <div><strong>Program Latihan:</strong> {{ $user->kategoriLatihan->pluck('nama')->join(', ') }}</div>
            @endif
            <div><strong>Kelas:</strong> {{ $user->kelas?->nama ?? 'Belum dialokasikan (akan diatur Admin)' }}</div>
        </div>

        <div style="text-align: center; margin: 24px 0;">
            <a href="{{ $loginUrl }}" style="display: inline-block; background: #2f6f4f; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 14px; padding: 12px 26px; border-radius: 8px;">
                Masuk ke LMS Kids
            </a>
        </div>
    </div>
</body>
</html>
