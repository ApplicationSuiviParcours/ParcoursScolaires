<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Services\ReinscriptionService;
use Illuminate\Http\Request;
use App\Models\Inscription;
use App\Models\Eleve;
use App\Models\Classe;
use App\Models\AnneeScolaire;
use App\Models\User;
use App\Models\ParentEleve;
use App\Models\Reinscription;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Mail\CompteUtilisateurCree;

class InscriptionController extends Controller
{
    /**
     * Affiche la liste des inscriptions
     */
    public function index(Request $request)
    {
        
        $query = Inscription::query()->with(['eleve', 'classe', 'anneeScolaire']);
        
        // Filtres
        if ($request->filled('classe_id')) {
            $query->where('classe_id', $request->classe_id);
        }
        
        if ($request->filled('annee_scolaire_id')) {
            $query->where('annee_scolaire_id', $request->annee_scolaire_id);
        }
        
        if ($request->filled('statut')) {
            // « inscrit », « active » et « 1 » comptent tous comme actives
            $request->statut === '1'
                ? $query->actives()
                : $query->whereNotIn('statut', Inscription::STATUTS_ACTIFS);
        }

        if ($request->filled('search')) {
            $mot = $request->search;
            $query->whereHas('eleve', fn ($q) => $q->where(fn ($q) => $q->where('nom', 'like', "%{$mot}%")
                ->orWhere('prenom', 'like', "%{$mot}%")->orWhere('matricule', 'like', "%{$mot}%")));
        }

        $inscriptions = $query->orderBy('date_inscription', 'desc')->paginate(\App\Support\Pagination::parPage())->withQueryString();

        // Pour les filtres
        $classes = Classe::query()->orderBy('nom')->get();
        $anneesScolaires = AnneeScolaire::query()->orderBy('nom', 'desc')->get();

        $anneeActive = $anneesScolaires->firstWhere('active', true);
        $stats = [
            'total' => Inscription::count(),
            'actives' => Inscription::query()->actives()->count(),
            'annee_active' => $anneeActive ? Inscription::query()->actives()->where('annee_scolaire_id', $anneeActive->id)->count() : null,
            'annee_nom' => $anneeActive?->nom,
        ];

        return view('admin.inscriptions.index', compact('inscriptions', 'classes', 'anneesScolaires', 'stats'));
    }

    /**
     * Show the form for creating a new inscription.
     */
    public function create(Request $request)
    {
        $anneeActive = AnneeScolaire::query()->where('active', true)->first();
        $inscription = new Inscription([
            'eleve_id' => $request->get('eleve_id'),
            'classe_id' => $request->get('classe_id'),
            'annee_scolaire_id' => $anneeActive?->id,
            'date_inscription' => now(),
            'statut' => '1',
        ]);

        return view('admin.inscriptions.formulaire', $this->donneesFormulaire($inscription) + [
            'parents' => ParentEleve::orderBy('nom')->orderBy('prenom')->get(),
        ]);
    }

    /** Listes du formulaire ; chaque classe porte son année et ses places occupées. */
    private function donneesFormulaire(Inscription $inscription): array
    {
        $classes = Classe::query()->withCount(['inscriptions as inscrits' => fn ($q) => $q->actives()->when($inscription->exists, fn ($q) => $q->whereKeyNot($inscription->id))])
            ->orderBy('nom')->get()
            ->map(fn ($c) => ['id' => $c->id, 'nom' => $c->nom, 'annee' => $c->annee_scolaire_id, 'places' => $c->capacite ? max(0, $c->capacite - $c->inscrits) : null]);

        return [
            'inscription' => $inscription,
            'anneesScolaires' => AnneeScolaire::query()->orderBy('date_debut', 'desc')->get(),
            'classes' => $classes,
            'eleves' => Eleve::query()->where(fn ($q) => $q->where('statut', true)->when($inscription->eleve_id, fn ($q) => $q->orWhere('id', $inscription->eleve_id)))
                ->orderBy('nom')->orderBy('prenom')->get(),
        ];
    }

    /**
     * Store a newly created inscription in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'is_new_eleve' => 'required|boolean',
            'eleve_id' => 'required_if:is_new_eleve,0|nullable|exists:eleves,id',
            'classe_id' => 'required|exists:classes,id',
            'annee_scolaire_id' => 'required|exists:annee_scolaires,id',
            'date_inscription' => 'required|date',
            'statut' => 'sometimes|boolean',
            'observation' => 'nullable|string',
            // Validation pour le nouvel élève
            'nom' => 'required_if:is_new_eleve,1|nullable|string|max:255',
            'prenom' => 'required_if:is_new_eleve,1|nullable|string|max:255',
            'date_naissance' => 'required_if:is_new_eleve,1|nullable|date',
            'lieu_naissance' => 'required_if:is_new_eleve,1|nullable|string|max:255',
            'genre' => 'required_if:is_new_eleve,1|nullable|in:m,f,M,F',
            'adresse' => 'required_if:is_new_eleve,1|nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'parent_id' => 'nullable|exists:parent_eleves,id',
            // Validation pour le nouveau parent (Nouvel Parent)
            'is_new_parent' => 'sometimes|boolean',
            'parent_nom' => 'required_if:is_new_parent,1|nullable|string|max:255',
            'parent_prenom' => 'required_if:is_new_parent,1|nullable|string|max:255',
            'parent_genre' => 'required_if:is_new_parent,1|nullable|in:m,f',
            'parent_telephone' => ['required_if:is_new_parent,1', 'nullable', 'string', 'max:20', new \App\Rules\TelephoneDeConnexion],
            'parent_adresse' => 'required_if:is_new_parent,1|nullable|string|max:500',
            'parent_email' => 'nullable|email|max:255|unique:parent_eleves,email',
            'parent_profession' => 'nullable|string|max:255',
            'parent_date_naissance' => 'nullable|date|before:today',
            'parent_lieu_naissance' => 'nullable|string|max:255',
            'parent_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'parent_notes' => 'nullable|string|max:1000',
        ]);

        try {
            return \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
                $eleveId = $request->eleve_id;

                // Si c'est un nouvel élève, on le crée d'abord
                if ($request->is_new_eleve == '1') {
                    $eleveData = [
                        'nom' => $request->nom,
                        'prenom' => $request->prenom,
                        'date_naissance' => $request->date_naissance,
                        'lieu_naissance' => $request->lieu_naissance,
                        'genre' => $request->genre,
                        'adresse' => $request->adresse,
                        'email' => $request->email,
                        'statut' => true,
                        'date_inscription' => $request->date_inscription,
                    ];

                    // Gérer la photo
                    if ($request->hasFile('photo')) {
                        $path = $request->file('photo')->store('eleves/photos', 'public');
                        $eleveData['photo'] = $path;
                    }

                    $eleve = Eleve::create($eleveData);
                    $eleveId = $eleve->id;

                    $parentId = $request->parent_id;

                    // Si on demande la création d'un nouveau parent (Nouvel Parent)
                    if ($request->is_new_parent == '1') {
                        $parentData = [
                            'nom' => $request->parent_nom,
                            'prenom' => $request->parent_prenom,
                            'genre' => $request->parent_genre,
                            'telephone' => $request->parent_telephone,
                            'adresse' => $request->parent_adresse,
                            'profession' => $request->parent_profession,
                            'email' => $request->parent_email,
                            'date_naissance' => $request->parent_date_naissance,
                            'lieu_naissance' => $request->parent_lieu_naissance,
                            'notes' => $request->parent_notes,
                            'statut' => true,
                        ];

                        // Gérer la photo du parent
                        if ($request->hasFile('parent_photo')) {
                            $path = $request->file('parent_photo')->store('parents/photos', 'public');
                            $parentData['photo'] = $path;
                        }

                        $parent = ParentEleve::create($parentData);
                        $parentId = $parent->id;

                        // Créer un compte utilisateur pour le parent
                        $parentEmail = $request->parent_email ?? strtolower($request->parent_prenom . '.' . $request->parent_nom . '@parent.scolaireparcours.com');
                        if (User::where('email', $parentEmail)->exists()) {
                            $parentEmail = strtolower($request->parent_prenom . '.' . $request->parent_nom . '_' . rand(100, 999) . '@parent.scolaireparcours.com');
                        }

                        $motDePasseParent = User::genererMotDePasseProvisoire();
                        $userParent = User::create([
                            'name'      => $request->parent_prenom . ' ' . $request->parent_nom,
                            'email'     => $parentEmail,
                            'password'  => \Illuminate\Support\Facades\Hash::make($motDePasseParent),
                            'role'      => 'parent',
                            'is_active' => true,
                        ]);

                        $userParent->assignRole('parent');
                        $parent->user_id = $userParent->id;
                        $parent->save();
                        $userParent->signalerMotDePasseProvisoire($motDePasseParent, $parent->matricule);

                        // Envoi de l'email si email réel fourni
                        $aVraiEmailParent = $request->parent_email 
                            && !str_ends_with($parentEmail, '@parent.scolaireparcours.com');

                        if ($aVraiEmailParent) {
                            try {
                                Mail::to($parentEmail)->send(new CompteUtilisateurCree(
                                    $request->parent_prenom . ' ' . $request->parent_nom,
                                    $parentEmail,
                                    $motDePasseParent,
                                    'parent',
                                    $parent->matricule ?? 'N/A',
                                    $parent->telephone
                                ));
                            } catch (\Exception $mailException) {
                                \Log::warning('Email parent non envoyé pour ' . $parentEmail . ' : ' . $mailException->getMessage());
                                session()->flash('warning', '⚠️ Le compte parent a été créé mais l\'email n\'a pas pu être envoyé à ' . $parentEmail . '. Vérifiez la configuration SMTP.');
                            }
                        }
                    }

                    // Associer au parent si fourni
                    if (!empty($parentId)) {
                        $eleve->parents()->attach($parentId, ['lien_parental' => 'Parent']);
                    }

                    // ✅ AUTOMATIQUE: Créer un compte utilisateur pour le nouvel élève s'il n'en a pas
                    if (!$eleve->user_id) {
                        $email = $eleve->email ?? $eleve->matricule . '@scolaireparcours.com';
                        
                        // Vérifier l'unicité de l'email
                        if (User::where('email', $email)->exists()) {
                            $email = $eleve->matricule . '_' . rand(100, 999) . '@scolaireparcours.com';
                        }

                        $motDePasse = User::genererMotDePasseProvisoire();

                        $user = User::create([
                            'name'      => $eleve->prenom . ' ' . $eleve->nom,
                            'email'     => $email,
                            'password'  => \Illuminate\Support\Facades\Hash::make($motDePasse),
                            'role'      => 'eleve',
                            'is_active' => true,
                        ]);

                        $user->assignRole('eleve');
                        $eleve->update(['user_id' => $user->id]);
                        $user->signalerMotDePasseProvisoire($motDePasse, $eleve->matricule);

                        // Envoi de l'email avec les identifiants
                        // On n'envoie que si l'élève a une vraie adresse email (pas une adresse fictive générée)
                        $aVraiEmail = $eleve->email
                            && !str_ends_with($email, '@scolaireparcours.com');

                        if ($aVraiEmail) {
                            try {
                                Mail::to($email)->send(new CompteUtilisateurCree(
                                    $eleve->prenom . ' ' . $eleve->nom,
                                    $email,
                                    $motDePasse,
                                    'eleve',
                                    $eleve->matricule
                                ));
                            } catch (\Exception $mailException) {
                                \Log::warning('Email non envoyé pour ' . $email . ' : ' . $mailException->getMessage());
                                session()->flash('warning', '⚠️ Le compte a été créé mais l\'email n\'a pas pu être envoyé à ' . $email . '. Vérifiez la configuration SMTP.');
                            }
                        } else {
                            \Log::info('Pas d\'email envoyé pour ' . $email . ' : adresse non renseignée ou fictive.');
                            session()->flash('warning', '⚠️ Aucun email n\'a été envoyé car cet élève n\'a pas d\'adresse email réelle. Pensez à la renseigner dans son profil.');
                        }
                    }

                    // Vérifier la capacité de la classe
                    $classe = Classe::find($request->classe_id);
                    $nbInscriptions = Inscription::query()->actives()->where('classe_id', $request->classe_id)
                        ->where('annee_scolaire_id', $request->annee_scolaire_id)
                        ->count();

                    if ($nbInscriptions >= $classe->capacite) {
                        throw new \Exception('Cette classe a atteint sa capacité maximale (' . $classe->capacite . ' élèves).');
                    }

                    // Créer l'inscription
                    $inscription = Inscription::create([
                        'eleve_id' => $eleveId,
                        'classe_id' => $request->classe_id,
                        'annee_scolaire_id' => $request->annee_scolaire_id,
                        'date_inscription' => $request->date_inscription,
                        'statut' => $request->statut ?? true,
                        'observation' => $request->observation,
                    ]);

                    return redirect()
                        ->route('admin.inscriptions.index')
                        ->with('success', 'Inscription créée avec succès. Compte utilisateur généré automatiquement.');
                } else {
                    // C'est une réinscription
                    $eleve = Eleve::findOrFail($eleveId);
                    $parentId = $request->parent_id;

                    // Associer au parent si fourni
                    if (!empty($parentId)) {
                        if (!$eleve->parents()->where('parent_eleve_id', $parentId)->exists()) {
                            $eleve->parents()->attach($parentId, ['lien_parental' => 'Parent']);
                        }
                    }
                    
                    $targetAnnee = AnneeScolaire::findOrFail($request->annee_scolaire_id);

                    // 1. Trouver l'année de la dernière inscription ou réinscription
                    $inscriptionAnneeIds = Inscription::query()
                        ->where('eleve_id', $eleveId)
                        ->pluck('annee_scolaire_id');
                        
                    $latestInscription = AnneeScolaire::query()
                        ->whereIn('id', $inscriptionAnneeIds)
                        ->orderBy('date_debut', 'desc')
                        ->first();

                    $reinscriptionAnneeIds = Reinscription::query()
                        ->where('eleve_id', $eleveId)
                        ->pluck('annee_scolaire_id');
                        
                    $latestReinscription = AnneeScolaire::query()
                        ->whereIn('id', $reinscriptionAnneeIds)
                        ->orderBy('date_debut', 'desc')
                        ->first();

                    $latestYear = null;
                    if ($latestInscription && $latestReinscription) {
                        $latestYear = $latestInscription->date_debut > $latestReinscription->date_debut ? $latestInscription : $latestReinscription;
                    } else {
                        $latestYear = $latestInscription ?? $latestReinscription;
                    }

                    // 2. Vérifier si l'année cible est bien APRÈS la dernière année connue
                    if ($latestYear && $targetAnnee->date_debut <= $latestYear->date_debut) {
                        throw new \Exception("La réinscription n'est possible que pour une année scolaire ultérieure à sa dernière inscription (" . $latestYear->nom . ").");
                    }

                    // Vérifier si la réinscription existe déjà
                    $existingReinscription = Reinscription::query()->where('eleve_id', $eleveId)
                        ->where('annee_scolaire_id', $request->annee_scolaire_id)
                        ->first();

                    if ($existingReinscription) {
                        $classeExistante = Classe::find($existingReinscription->classe_id);
                        $anneeExistante = AnneeScolaire::find($existingReinscription->annee_scolaire_id);
                        
                        throw new \Exception('Cet élève est déjà réinscrit pour l\'année scolaire ' . 
                                            $anneeExistante->nom . 
                                            ' dans la classe ' . 
                                            $classeExistante->nom);
                    }

                    $classe = Classe::find($request->classe_id);
                    $nbInscriptions = Reinscription::query()->where('classe_id', $request->classe_id)
                        ->where('annee_scolaire_id', $request->annee_scolaire_id)
                        ->where('statut', 'confirmee')
                        ->count();
                    
                    // Optionnel : vérifier si on atteint la capacité

                    $reinscription = Reinscription::create([
                        'eleve_id' => $eleveId,
                        'classe_id' => $request->classe_id,
                        'annee_scolaire_id' => $request->annee_scolaire_id,
                        'date_reinscription' => $request->date_inscription, // Utiliser la même date
                        'statut' => $request->statut ? 'confirmee' : 'en_attente',
                        'observation' => $request->observation,
                    ]);
                    $inscrit = app(ReinscriptionService::class)->appliquer($reinscription);

                    return redirect()
                        ->route('admin.reinscriptions.index')
                        ->with('success', 'Réinscription effectuée avec succès.' . match (true) {
                            $inscrit => ' L\'élève est inscrit dans sa classe.',
                            $reinscription->statut === 'confirmee' => ' L\'élève rejoindra sa classe à l\'activation de cette année scolaire.',
                            default => '',
                        });
                }
            });
        } catch (\Exception $e) {
            session()->forget('mots_de_passe'); // comptes annulés avec la transaction

            return back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Display the specified inscription.
     */
    public function show(Inscription $inscription)
    {
        $inscription->load(['eleve.parents', 'classe', 'anneeScolaire']);
        return view('admin.inscriptions.show', compact('inscription'));
    }

    /**
     * Show the form for editing the specified inscription.
     */
    public function edit(Inscription $inscription)
    {
        return view('admin.inscriptions.formulaire', $this->donneesFormulaire($inscription));
    }

    /**
     * Update the specified inscription in storage.
     */
    public function update(Request $request, Inscription $inscription)
    {
        $request->validate([
            'eleve_id' => 'required|exists:eleves,id',
            'classe_id' => 'required|exists:classes,id',
            // ✅ CORRECTION ICI AUSSI
            'annee_scolaire_id' => 'required|exists:annee_scolaires,id',
            'date_inscription' => 'required|date',
            'statut' => 'sometimes|boolean',
            'observation' => 'nullable|string',
        ]);

        // Vérifier la capacité de la classe (en excluant cette inscription)
        $classe = Classe::find($request->classe_id);
        $nbInscriptions = Inscription::query()->actives()->where('classe_id', $request->classe_id)
            ->where('annee_scolaire_id', $request->annee_scolaire_id)
            ->where('id', '!=', $inscription->id)
            ->count();

        if ($nbInscriptions >= $classe->capacite) {
            return back()
                ->withInput()
                ->withErrors([
                    'classe_id' => 'Cette classe a atteint sa capacité maximale (' . $classe->capacite . ' élèves).'
                ]);
        }

        // Mise à jour
        $inscription->update([
            'eleve_id' => $request->eleve_id,
            'classe_id' => $request->classe_id,
            'annee_scolaire_id' => $request->annee_scolaire_id,
            'date_inscription' => $request->date_inscription,
            'statut' => $request->statut ?? $inscription->statut,
            'observation' => $request->observation,
        ]);

        return redirect()
            ->route('admin.inscriptions.show', $inscription)
            ->with('success', 'Inscription mise à jour avec succès.');
    }

    /**
     * Vérifier si un élève peut être inscrit (pour AJAX)
     */
    public function checkEligibility(Request $request)
    {
        $eleve_id = $request->get('eleve_id');
        $classe_id = $request->get('classe_id');
        $annee_scolaire_id = $request->get('annee_scolaire_id');
        $inscription_id = $request->get('inscription_id');

        if (!$eleve_id || !$classe_id || !$annee_scolaire_id) {
            return response()->json(['error' => 'Paramètres manquants'], 400);
        }

        // ✅ Vérifier si l'élève est déjà inscrit cette année
        $queryAnnee = Inscription::query()->actives()->where('eleve_id', $eleve_id)
            ->where('annee_scolaire_id', $annee_scolaire_id);
        
        if ($inscription_id) {
            $queryAnnee->where('id', '!=', $inscription_id);
        }
        
        $dejaInscritCetteAnnee = $queryAnnee->exists();
        
        // Vérifier si l'élève est déjà inscrit dans cette classe spécifiquement
        $queryClasse = Inscription::query()->actives()->where('eleve_id', $eleve_id)
            ->where('classe_id', $classe_id)
            ->where('annee_scolaire_id', $annee_scolaire_id);
        
        if ($inscription_id) {
            $queryClasse->where('id', '!=', $inscription_id);
        }
        
        $dejaInscritCetteClasse = $queryClasse->exists();

        // Vérifier les places disponibles
        $classe = Classe::find($classe_id);
        $queryPlaces = Inscription::query()->actives()->where('classe_id', $classe_id)
            ->where('annee_scolaire_id', $annee_scolaire_id);
        
        if ($inscription_id) {
            $queryPlaces->where('id', '!=', $inscription_id);
        }
        
        $nbInscriptions = $queryPlaces->count();
        $placesDisponibles = $classe ? ($classe->capacite - $nbInscriptions) : 0;

        // Déterminer le message
        $message = '';
        $peutInscrire = true;
        
        if ($dejaInscritCetteAnnee) {
            $message = '❌ Cet élève est déjà inscrit pour cette année scolaire.';
            $peutInscrire = false;
        } elseif ($dejaInscritCetteClasse) {
            $message = '❌ Cet élève est déjà inscrit dans cette classe.';
            $peutInscrire = false;
        } elseif ($placesDisponibles <= 0) {
            $message = '❌ Cette classe n\'a plus de places disponibles.';
            $peutInscrire = false;
        } else {
            $message = '✅ Éligible - ' . $placesDisponibles . ' place(s) disponible(s)';
        }

        return response()->json([
            'deja_inscrit_annee' => $dejaInscritCetteAnnee,
            'deja_inscrit_classe' => $dejaInscritCetteClasse,
            'deja_inscrit' => $dejaInscritCetteClasse || $dejaInscritCetteAnnee,
            'places_disponibles' => $placesDisponibles,
            'peut_inscrire' => $peutInscrire,
            'message' => $message
        ]);
    }

    /**
     * Activer/Désactiver le statut d'une inscription
     */
    public function toggleStatus(Inscription $inscription)
    {
        $inscription->statut = !$inscription->statut;
        $inscription->save();

        return back()->with('success', 
            $inscription->statut ? 'Inscription activée avec succès.' : 'Inscription désactivée avec succès.'
        );
    }

    /**
     * Remove the specified inscription from storage.
     */
    public function destroy(Inscription $inscription)
    {
        $inscription->delete();

        return redirect()
            ->route('admin.inscriptions.index')
            ->with('success', 'Inscription supprimée avec succès.');
    }
}