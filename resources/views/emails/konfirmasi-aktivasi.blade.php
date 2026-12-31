<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Konfirmasi Aktivasi Akun</title>
</head>
<body style="font-family: 'Segoe UI', Arial, sans-serif; background: #f4f9f6; margin: 0; padding: 24px; color: #1e293b;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; border-top: 4px solid #7a1a2e; padding: 28px;">
        <h2 style="margin: 0 0 10px; color: #1e293b; font-size: 20px;">Konfirmasi Alamat Email Anda</h2>
        <p style="margin: 0 0 14px; font-size: 14px; line-height: 1.6; color: #475569;">
            Halo <strong>{{ $user->name }}</strong>,<br>
            Terima kasih telah mendaftar di <strong>LMS Kids</strong>. Berikut data akun pendaftaran Anda:
        </p>

        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px; font-size: 13px; line-height: 1.7;">
            <div><strong>Nama:</strong> {{ $user->name }}</div>
            <div><strong>Username (NIK):</strong> {{ $user->nik ?? $user->username }}</div>
            <div><strong>Password Awal:</strong> Nomor HP yang Anda daftarkan</div>
            <div><strong>Email:</strong> {{ $user->email }}</div>
            @if($user->relationLoaded('kategoriLatihan') && $user->kategoriLatihan->isNotEmpty())
                <div><strong>Program Latihan:</strong> {{ $user->kategoriLatihan->pluck('nama')->join(', ') }}</div>
            @endif
        </div>

        <p style="margin: 0 0 18px; font-size: 14px; line-height: 1.6; color: #475569;">
            Silakan klik tombol di bawah ini untuk mengonfirmasi alamat email Anda. Setelah email terkonfirmasi, Admin akan melakukan validasi aktivasi akun dan mengalokasikan kelas Anda.
        </p>

        <div style="text-align: center; margin: 24px 0;">
            <a href="{{ $verifyUrl }}" style="display: inline-block; background: #133c6a; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 14px; padding: 12px 26px; border-radius: 8px;">
                Konfirmasi Email Sekarang
            </a>
        </div>

        <p style="margin: 0; font-size: 12px; color: #64748b; line-height: 1.6; word-break: break-all;">
            Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser:<br>
            <a href="{{ $verifyUrl }}" style="color: #0284c7;">{{ $verifyUrl }}</a>
        </p>
    </div>
</body>
</html>
