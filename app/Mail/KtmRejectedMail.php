<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class KtmRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $name;
    public string $rejectionReason;
    public string $registerUrl;

    public function __construct(string $name, string $rejectionReason, ?string $registerUrl = null)
    {
        $this->name = $name;
        $this->rejectionReason = $rejectionReason;
        $this->registerUrl = $registerUrl ?: route('register');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verifikasi KTM Ditolak - Silakan Daftar Ulang di Lungsur.in',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ktm_rejected',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
