<?php

namespace App\Mail;

use App\Models\Candidature;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class DecisionCandidature extends Mailable
{
    public function __construct(public Candidature $candidature, public string $url, public ?string $mot = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: trans('recrutement.mails.decision.sujet', ['offre' => $this->candidature->offre->tr('titre', $this->candidature->langue)]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.recrutement.decision');
    }
}
