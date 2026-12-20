<?php

namespace App\Mail;

use App\Models\Eleve;
use App\Models\Etablissement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class RelancePaiement extends Mailable implements ShouldQueue
{
    use Queueable;

    /** @var list<array{libelle: string, date: string, reste: string}> */
    public array $lignes;
    public string $ecole;
    public string $contact;
    public string $eleve;
    public string $total;

    public function __construct(Etablissement $ecole, Eleve $eleve, Collection $frais)
    {
        // Toujours en différé : relancer 500 parents ne doit pas bloquer la page du comptable.
        $this->onConnection(app()->runningUnitTests() ? 'sync' : 'database');

        // Valeurs simples : l'envoi différé n'a pas besoin de relire la base.
        $this->ecole = $ecole->nom;
        $this->contact = implode(' - ', array_filter([$ecole->telephone, $ecole->email]));
        $this->eleve = "$eleve->prenom $eleve->nom";
        $this->total = $ecole->montant($frais->sum('reste'));
        $this->lignes = $frais->map(fn ($f) => ['libelle' => $f->libelle, 'date' => $f->date_limite->format('d/m/Y'), 'reste' => $ecole->montant($f->reste)])->values()->all();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Paiement en retard - $this->eleve");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.relance-paiement');
    }
}
