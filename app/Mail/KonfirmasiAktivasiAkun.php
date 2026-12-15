<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class KonfirmasiAktivasiAkun extends Mailable
{
    use Queueable, SerializesModels;

    public string $verifyUrl;

    public function __construct(public User $user)
    {
        $this->verifyUrl = route('email.verify', ['token' => $user->activation_token]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Konfirmasi Aktivasi Akun — LMS Kids',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.konfirmasi-aktivasi',
        );
    }
}
