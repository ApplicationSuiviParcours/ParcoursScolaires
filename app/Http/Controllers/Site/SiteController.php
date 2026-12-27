<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\NouvelleDemandeDemo;
use App\Models\DemandeDemo;
use App\Models\Formule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/** Site de présentation public de GEST'PARC. */
class SiteController extends Controller
{
    /** Pages publiques, dans l'ordre du plan du site. */
    public const PAGES = [
        'site.accueil' => '/',
        'site.fonctionnalites' => '/fonctionnalites',
        'site.parcours' => '/parcours-scolaire',
        'site.tarifs' => '/tarifs',
        'site.securite' => '/securite',
        'site.demo' => '/demander-une-demo',
        'site.mentions' => '/mentions-legales',
        'site.confidentialite' => '/confidentialite',
        'site.conditions' => '/conditions-utilisation',
        'application-mobile' => '/application-mobile',
    ];

    public function tarifs()
    {
        $formules = Formule::where('actif', true)->orderBy('prix')->get();

        return view('site.tarifs', compact('formules'));
    }

    public function demo()
    {
        return view('site.demo');
    }

    public function envoyerDemo(Request $request)
    {
        // Champ invisible : seul un robot le remplit. On fait comme si tout allait bien.
        if (filled($request->input('site_web'))) {
            return redirect()->route('site.demo')->with('demande_envoyee', true);
        }

        $donnees = $request->validate([
            'nom' => 'required|string|max:120',
            'fonction' => 'nullable|string|max:120',
            'ecole' => 'required|string|max:160',
            'pays' => 'required|string|max:80',
            'ville' => 'nullable|string|max:80',
            'effectif' => ['nullable', Rule::in(array_keys(DemandeDemo::EFFECTIFS))],
            'telephone' => ['required', 'string', 'max:40', 'regex:/^[0-9 +().-]{6,}$/'],
            'email' => 'nullable|email|max:160',
            'message' => 'nullable|string|max:2000',
            'accord' => 'accepted',
        ], [
            'nom.required' => 'Indiquez votre nom.',
            'ecole.required' => 'Indiquez le nom de votre établissement.',
            'pays.required' => 'Indiquez votre pays.',
            'telephone.required' => 'Indiquez un numéro de téléphone.',
            'telephone.regex' => 'Ce numéro de téléphone n\'est pas valide.',
            'email.email' => 'Cette adresse e-mail n\'est pas valide.',
            'accord.accepted' => 'Acceptez d\'être recontacté pour envoyer votre demande.',
        ]);

        // E-mail facultatif : la colonne n'accepte pas l'absence de valeur, on garde une chaîne vide
        $donnees['email'] ??= '';

        $demande = DemandeDemo::create($donnees);

        if ($destinataire = config('site.email')) {
            try {
                Mail::to($destinataire)->send(new NouvelleDemandeDemo($demande));
            } catch (\Throwable $e) {
                // La demande est enregistrée : elle reste visible dans l'espace super administrateur.
                Log::warning('Demande de démo : e-mail non envoyé', ['demande' => $demande->id, 'erreur' => $e->getMessage()]);
            }
        }

        return redirect()->route('site.demo')->with('demande_envoyee', true);
    }

    public function plan()
    {
        $adresses = collect(self::PAGES)->keys()->map(fn ($nom) => route($nom));

        return response()->view('site.plan', compact('adresses'))->header('Content-Type', 'application/xml');
    }
}
