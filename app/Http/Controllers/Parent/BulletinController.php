<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Eleve;
use App\Models\Bulletin;
use App\Models\AnneeScolaire;
use App\Services\CalculBulletinService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BulletinController extends Controller
{
    public function index(Request $request, Eleve $eleve)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        
        if (!$user || !$user->isParent()) {
            abort(403, 'Accès non autorisé.');
        }

        // Récupérer les bulletins de l'élève
        $query = Bulletin::query()->where('eleve_id', $eleve->id)
            ->with(['classe', 'anneeScolaire']);

        // Appliquer les filtres
        if ($request->filled('periode')) {
            $query->where('periode', $request->periode);
        }
        if ($request->filled('annee_scolaire_id')) {
            $query->where('annee_scolaire_id', $request->annee_scolaire_id);
        }

        $bulletins = $query->orderBy('date_bulletin', 'desc')->paginate(12);

        // Récupérer les périodes distinctes pour les filtres
        $periodes = Bulletin::query()->where('eleve_id', $eleve->id)
            ->distinct('periode')
            ->pluck('periode')
            ->filter()
            ->values();

        // Récupérer les années scolaires qui ont des bulletins
        $anneeScolaireIds = Bulletin::query()->where('eleve_id', $eleve->id)
            ->whereNotNull('annee_scolaire_id')
            ->distinct('annee_scolaire_id')
            ->pluck('annee_scolaire_id');

        $anneesScolaires = AnneeScolaire::query()->whereIn('id', $anneeScolaireIds)
            ->orderBy('date_debut', 'desc')
            ->get();

        // Statistiques
        $stats = [
            'total' => Bulletin::query()->where('eleve_id', $eleve->id)->count(),
            'moyenne_globale' => round(Bulletin::query()->where('eleve_id', $eleve->id)->avg('moyenne_generale') ?? 0, 2),
            'dernier' => Bulletin::query()->where('eleve_id', $eleve->id)
                ->latest('date_bulletin')
                ->first(),
        ];

        return view('parent.bulletin-enfant', compact('eleve', 'bulletins', 'periodes', 'anneesScolaires', 'stats'));
    }

    public function show(Eleve $eleve, Bulletin $bulletin)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->isParent()) abort(403, 'Accès non autorisé.');
        if ($bulletin->eleve_id !== $eleve->id) abort(404);

        return view('parent.bulletin-detail', $this->getBulletinData($eleve, $bulletin));
    }

    public function imprimer(Eleve $eleve, Bulletin $bulletin)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->isParent()) abort(403, 'Accès non autorisé.');
        if ($bulletin->eleve_id !== $eleve->id) abort(404);

        return view('admin.bulletins.print', $this->getBulletinData($eleve, $bulletin));
    }

    public function telecharger(Eleve $eleve, Bulletin $bulletin)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->isParent()) abort(403, 'Accès non autorisé.');
        if ($bulletin->eleve_id !== $eleve->id) abort(404);

        $data = $this->getBulletinData($eleve, $bulletin);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.bulletins.print', $data);
        return $pdf->download('bulletin_' . $eleve->nom . '_' . $bulletin->periode . '.pdf');
    }

    protected function getBulletinData(Eleve $eleve, Bulletin $bulletin)
    {
        // Charger les relations de base
        $bulletin->load([
            'classe',
            'anneeScolaire',
        ]);

        $resultat = app(CalculBulletinService::class)->pourBulletin($bulletin);
        $notesParMatiere = $resultat['matieres'];
        $totalPoints = $resultat['total_points'];
        $totalCoefficients = $resultat['total_coefficients'];
        $moyenneGenerale = $bulletin->moyenne_generale ?? $resultat['moyenne'] ?? 0;

        // Calculer la moyenne de la classe
        $moyenneClasse = $bulletin->moyenne_classe ?? Bulletin::query()->where('classe_id', $bulletin->classe_id)
            ->where('periode', $bulletin->periode)
            ->where('annee_scolaire_id', $bulletin->annee_scolaire_id)
            ->avg('moyenne_generale') ?? 0;

        // Mention
        $mention = $moyenneGenerale >= 16 ? 'Très bien' : 
                  ($moyenneGenerale >= 14 ? 'Bien' : 
                  ($moyenneGenerale >= 12 ? 'Assez bien' : 
                  ($moyenneGenerale >= 10 ? 'Passable' : 'Insuffisant')));
        
        $estAdmis = $moyenneGenerale >= \App\Models\Etablissement::courant()->seuil_sur20;

        // Appréciations (si vous avez une table dédiée)
        $appreciations = collect([]);
        $totalCoeffs = $totalCoefficients;

        // Message de debug pour la vue
        if ($resultat['nombre_notes'] === 0) {
            session()->flash('debug_message', 'Aucune note trouvée pour ce bulletin. Vérifiez que des notes sont associées.');
        }

        return compact(
            'eleve', 
            'bulletin', 
            'notesParMatiere', 
            'moyenneGenerale', 
            'moyenneClasse', 
            'totalPoints', 
            'totalCoefficients',
            'totalCoeffs',
            'mention',
            'estAdmis',
            'appreciations'
        );
    }
}