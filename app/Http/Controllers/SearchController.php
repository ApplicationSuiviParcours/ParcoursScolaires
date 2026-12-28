<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Eleve;
use App\Models\Classe;
use App\Models\Enseignant;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->get('q');
        
        $results = [
            'eleves' => [],
            'classes' => [],
            'enseignants' => [],
        ];
        
        if ($query && mb_strlen($query) >= 2) {
            $motif = '%' . $query . '%';
            $results['eleves'] = Eleve::query()
                ->where(fn ($q) => $q->where('nom', 'like', $motif)->orWhere('prenom', 'like', $motif)->orWhere('matricule', 'like', $motif))
                ->with(['inscriptions' => fn ($q) => $q->actives()->with('classe:id,nom')])
                ->orderBy('nom')->limit(10)->get();

            $results['classes'] = Classe::query()->where('nom', 'like', $motif)
                ->with('anneeScolaire:id,nom,active')->withCount(['inscriptions' => fn ($q) => $q->actives()])
                ->orderByDesc('annee_scolaire_id')->limit(10)->get();

            $results['enseignants'] = Enseignant::query()
                ->where(fn ($q) => $q->where('nom', 'like', $motif)->orWhere('prenom', 'like', $motif)->orWhere('matricule', 'like', $motif))
                ->orderBy('nom')->limit(10)->get();
        }

        return view('search.results', compact('results', 'query'));
    }
    
    public function live(Request $request)
    {
        $query = $request->get('q');
        
        // Version simplifiée pour AJAX
        $results = [
            'eleves' => Eleve::query()->where('nom', 'like', "%{$query}%")
                ->orWhere('prenom', 'like', "%{$query}%")
                ->limit(3)
                ->get(['id', 'nom', 'prenom', 'matricule']),
                
            'classes' => Classe::query()->where('nom', 'like', "%{$query}%")
                ->limit(3)
                ->get(['id', 'nom']),
        ];
        
        return response()->json($results);
    }
}