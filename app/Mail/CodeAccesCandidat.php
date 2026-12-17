<?php

namespace App\Mail;

use App\Models\Candidat;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CodeAccesCandidat extends Mailable
{
    public function __construct(public Candidat $candidat, public string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: trans('recrutement.mails.code.sujet', ['code' => $this->code]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.recrutement.code');
    }
}
