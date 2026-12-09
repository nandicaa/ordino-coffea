<?php

namespace App\Mail;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TemporaryPasswordMail extends Mailable
{
    public function __construct(public Authenticatable $user, public string $password) {}
    public function envelope(): Envelope { return new Envelope(subject: 'Akun Ordino Coffee untukmu'); }
    public function content(): Content { return new Content(view: 'mail.temporary-password'); }
}
