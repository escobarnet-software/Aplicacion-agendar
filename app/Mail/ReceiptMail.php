<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Comprobante por correo de una reserva o un pedido (cada cambio importante). */
class ReceiptMail extends Mailable
{
    /**
     * @param  array<int, array{0:string,1:string}>  $rows  filas «dato: valor»
     * @param  array<int, array{0:string,1:string}>  $items  productos del pedido
     */
    public function __construct(
        public string $subjectLine,
        public string $heading,
        public string $intro,
        public array $rows,
        public string $url,
        public string $businessName,
        public array $items = [],
        public ?string $total = null,
        public ?string $note = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.receipt');
    }
}
