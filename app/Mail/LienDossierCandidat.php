<?php

namespace App\Mail;

use App\Models\Candidat;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LienDossierCandidat extends Mailable
{
    public function __construct(public Candidat $candidat, public string $url, public bool $confirmation = false) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: trans($this->confirmation ? 'recrutement.mails.lien.sujet_confirmation' : 'recrutement.mails.lien.sujet'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.recrutement.lien');
    }
}
