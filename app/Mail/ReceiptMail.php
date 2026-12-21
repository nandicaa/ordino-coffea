<?php

namespace App\Mail;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ReceiptMail extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope { return new Envelope(subject: "Struk Ordino Coffee #{$this->order->order_code}"); }
    public function content(): Content { return new Content(view: 'mail.receipt'); }
    public function attachments(): array
    {
        return [Attachment::fromData(fn () => Pdf::loadView('pdf.receipt', ['order' => $this->order])->setPaper([0, 0, 226, 600])->output(), "struk-{$this->order->order_code}.pdf")->withMime('application/pdf')];
    }
}
