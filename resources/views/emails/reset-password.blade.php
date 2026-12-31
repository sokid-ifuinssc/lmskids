<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Reset Kata Sandi</title>
</head>
<body style="font-family: 'Segoe UI', Arial, sans-serif; background: #f4f9f6; margin: 0; padding: 24px; color: #1e293b;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; border-top: 4px solid #7a1a2e; padding: 28px;">
        <h2 style="margin: 0 0 10px; color: #1e293b; font-size: 20px;">Permintaan Reset Kata Sandi</h2>
        <p style="margin: 0 0 14px; font-size: 14px; line-height: 1.6; color: #475569;">
            Halo <strong>{{ $user->name }}</strong>,<br>
            Kami menerima permintaan untuk mereset kata sandi akun <strong>LMS Kids</strong> Anda
            (Username: <strong>{{ $user->username }}</strong>).
        </p>

        <p style="margin: 0 0 18px; font-size: 14px; line-height: 1.6; color: #475569;">
            Klik tombol di bawah ini untuk membuat kata sandi baru. Tautan ini berlaku selama <strong>60 menit</strong>.
        </p>

        <div style="text-align: center; margin: 24px 0;">
            <a href="{{ $resetUrl }}" style="display: inline-block; background: #133c6a; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 14px; padding: 12px 26px; border-radius: 8px;">
                Reset Kata Sandi Sekarang
            </a>
        </div>

        <p style="margin: 0 0 10px; font-size: 12px; color: #64748b; line-height: 1.6; word-break: break-all;">
            Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser:<br>
            <a href="{{ $resetUrl }}" style="color: #0284c7;">{{ $resetUrl }}</a>
        </p>

        <p style="margin: 0; font-size: 12px; color: #94a3b8; line-height: 1.5;">
            Abaikan email ini jika Anda tidak merasa meminta reset kata sandi.
        </p>
    </div>
</body>
</html>
