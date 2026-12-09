<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class KtmApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $name;
    public string $loginUrl;

    public function __construct(string $name, ?string $loginUrl = null)
    {
        $this->name = $name;
        $this->loginUrl = $loginUrl ?: route('login');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verifikasi KTM Disetujui - Akun Lungsur.in Anda Sudah Aktif!',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ktm_approved',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
