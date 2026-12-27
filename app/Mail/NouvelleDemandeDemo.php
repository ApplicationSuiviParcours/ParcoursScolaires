<?php

namespace App\Mail;

use App\Models\DemandeDemo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Prévient l'équipe GEST'PARC qu'une école demande une démonstration. */
class NouvelleDemandeDemo extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public DemandeDemo $demande)
    {
        // En différé : le visiteur n'attend pas l'envoi de l'e-mail.
        $this->onConnection(app()->runningUnitTests() ? 'sync' : 'database');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Demande de démo - {$this->demande->ecole} ({$this->demande->pays})",
            replyTo: filled($this->demande->email) ? [$this->demande->email] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.nouvelle-demande-demo');
    }
}
