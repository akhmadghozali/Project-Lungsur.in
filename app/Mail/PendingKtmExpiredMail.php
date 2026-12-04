<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PendingKtmExpiredMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $name;
    public ?string $campus;
    public string $registerUrl;

    public function __construct(string $name, ?string $campus = null, ?string $registerUrl = null)
    {
        $this->name = $name;
        $this->campus = $campus;
        $this->registerUrl = $registerUrl ?: route('register');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Masa Verifikasi KTM Berakhir (>24 Jam) - Silakan Daftar Ulang di Lungsur.in',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pending_ktm_expired',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
