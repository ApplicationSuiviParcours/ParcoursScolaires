<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Etablissement;
use App\Services\CarteScolaireService;
use App\Support\FondCarte;
use App\Support\ImageDocument;
use App\Support\Palette;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * L'administrateur tient à jour l'identité de sa propre école.
 */
class MonEtablissementController extends Controller
{
    public function edit(Request $request): View
    {
        return view('etablissement.edit', ['etablissement' => $this->etablissement($request)]);
    }

    public function update(Request $request): RedirectResponse
    {
        $etablissement = $this->etablissement($request);

        $regles = Etablissement::reglesIdentite();
        $messages = Etablissement::messagesIdentite();

        foreach (Etablissement::IMAGES as $nom) {
            $regles[$nom] = ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048', 'dimensions:max_width=3000,max_height=3000'];
            $regles["retirer_$nom"] = ['nullable', 'boolean'];
            $messages += [
                "$nom.uploaded" => 'Le fichier n\'a pas pu être envoyé : il dépasse sans doute 2 Mo.',
                "$nom.mimes" => 'L\'image doit être au format PNG ou JPG.',
                "$nom.max" => 'L\'image ne doit pas dépasser 2 Mo.',
                "$nom.dimensions" => 'L\'image ne doit pas dépasser 3000 pixels de côté.',
            ];
        }

        $donnees = $request->validate($regles, $messages);
        $etablissement->fill(Arr::only($donnees, array_keys(Etablissement::reglesIdentite())));

        $nouvelles = $anciennes = [];

        foreach (Etablissement::IMAGES as $nom) {
            if ($request->hasFile($nom)) {
                $chemin = ImageDocument::enregistrer($request->file($nom), "etablissements/{$etablissement->id}", $nom);

                if ($chemin === null) {
                    Storage::disk(ImageDocument::DISQUE)->delete($nouvelles);

                    throw ValidationException::withMessages([$nom => 'Cette image est illisible. Essayez un autre fichier.']);
                }

                $nouvelles[] = $chemin;
            } elseif ($request->boolean("retirer_$nom")) {
                $chemin = null;
            } else {
                continue;
            }

            $anciennes[] = $etablissement->$nom;
            $etablissement->$nom = $chemin;
        }

        $etablissement->save();
        Storage::disk(ImageDocument::DISQUE)->delete(array_filter($anciennes));

        return redirect()->route('admin.etablissement.edit')
            ->with('success', 'Établissement mis à jour. Les prochains documents utiliseront ces informations.');
    }

    public function reglages(Request $request): RedirectResponse
    {
        $etablissement = $this->etablissement($request);
        $request->merge(['prefixe_matricule' => strtoupper(trim((string) $request->input('prefixe_matricule')))]);

        $donnees = $request->validateWithBag('reglages', [
            'systeme_periodes' => ['required', Rule::in(array_keys(Etablissement::PERIODES))],
            'note_max' => ['required', 'integer', Rule::in(Etablissement::NOTES_MAX)],
            'seuil_passage' => ['required', 'numeric', 'gt:0', 'lt:note_max'],
            'monnaie' => ['required', 'string', 'max:10'],
        ] + Etablissement::reglePrefixe($etablissement), [
            'seuil_passage.lt' => 'La moyenne de passage doit être inférieure à la note maximale.',
            'seuil_passage.gt' => 'La moyenne de passage doit être supérieure à zéro.',
        ] + Etablissement::messagesPrefixe());

        if ($donnees['systeme_periodes'] !== $etablissement->systeme_periodes && !$etablissement->periodesModifiables()) {
            throw ValidationException::withMessages([
                'systeme_periodes' => 'Des évaluations ou des bulletins existent déjà cette année : le découpage ne peut changer qu\'à la prochaine année scolaire.',
            ])->errorBag('reglages');
        }

        $etablissement->update($donnees);

        return redirect()->route('admin.etablissement.edit')->with('success', 'Réglages enregistrés.');
    }

    /** Modèle et couleurs des cartes scolaires. */
    public function carte(Request $request): RedirectResponse
    {
        $etablissement = $this->etablissement($request);

        $donnees = $request->validateWithBag('carte', [
            'carte_modele' => ['required', Rule::in(array_keys(FondCarte::MODELES))],
            'carte_couleur' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'carte_couleur2' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [
            'carte_couleur.regex' => 'Choisissez une couleur dans la liste.',
            'carte_couleur2.regex' => 'Choisissez une couleur dans la liste.',
        ]);

        // Une couleur laissée à sa valeur par défaut suit celle de l'école si elle change.
        $c1 = strtolower($donnees['carte_couleur']);
        $c2 = strtolower($donnees['carte_couleur2']);
        $etablissement->update([
            'carte_modele' => $donnees['carte_modele'],
            'carte_couleur' => $c1 === strtolower($etablissement->couleurPrincipale()) ? null : $c1,
            'carte_couleur2' => $c2 === FondCarte::accentPar($c1) ? null : $c2,
        ]);

        return redirect()->to(route('admin.etablissement.edit') . '#carte')->with('success', 'Carte scolaire enregistrée. Les prochaines cartes utiliseront ce modèle.');
    }

    /** Aperçu d'une carte fictive, pour essayer un modèle et des couleurs avant de les enregistrer. */
    public function apercuCarte(Request $request, CarteScolaireService $cartes): Response
    {
        $etablissement = $this->etablissement($request);
        [$c1, $c2] = $etablissement->carteCouleurs();

        $modele = array_key_exists((string) $request->query('modele'), FondCarte::MODELES) ? (string) $request->query('modele') : $etablissement->carteModele();
        $c1 = Palette::valide($request->query('c1')) ? strtolower($request->query('c1')) : $c1;
        $c2 = Palette::valide($request->query('c2')) ? strtolower($request->query('c2')) : $c2;

        $annee = $cartes->anneeEnCours() ?? new AnneeScolaire(['nom' => now()->year . '-' . (now()->year + 1)]);

        return response()->view('cartes.apercu', $cartes->donneesGabarit($etablissement, $annee, $modele, $c1, $c2, false) + [
            'carte' => [
                'nom' => 'EXEMPLE',
                'prenom' => 'Exemple fictif',
                'matricule' => 'EX-0001',
                'classe' => '6e A',
                'naissance' => '01/01/2014',
                'photo' => null,
                'photo_ronde' => null,
                'initiales' => 'EX',
                'qr' => $cartes->qr('Exemple fictif : cette carte n\'est pas valable.'),
            ],
        ])->header('X-Robots-Tag', 'noindex');
    }

    private function etablissement(Request $request): Etablissement
    {
        return Etablissement::findOrFail($request->user()->etablissement_id);
    }
}
