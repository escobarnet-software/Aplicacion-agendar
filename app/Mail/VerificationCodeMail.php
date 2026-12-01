<?php

namespace App\Mail;

use App\Models\ClientAccount;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VerificationCodeMail extends Mailable
{
    public function __construct(public ClientAccount $client, public string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->code.' es su código de '.config('saas.name'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.verification-code');
    }
}
