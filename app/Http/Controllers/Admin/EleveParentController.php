<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Eleve;
use App\Models\ParentEleve;
use App\Models\EleveParent;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\EleveParentsExport;
use App\Support\PdfListe;

/**
 * Exports des liens élève-parent (Excel et PDF).
 * Les liens eux-mêmes se gèrent depuis la fiche du parent (ParentAdminController).
 */
class EleveParentController extends Controller
{
    /**
     * Exporter toutes les relations au format PDF.
     */
    public function exportPdf()
    {
        PdfListe::verifier(EleveParent::query()->count(), 'Utilisez l\'export Excel.');

        $relations = EleveParent::query()->with(['eleve.inscriptionActive', 'parentEleve'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($relation) {
                $relation->classe_eleve = $relation->eleve->classe_actuelle;
                return $relation;
            });
        
        $stats = $this->getExportStats();
        
        $pdf = Pdf::loadView('admin.eleve_parents.exports.pdf', compact('relations', 'stats'));
        
        return $pdf->download('relations-eleves-parents-' . date('Y-m-d') . '.pdf');
    }

    /**
     * Exporter toutes les relations au format Excel.
     */
    public function exportExcel()
    {
        return Excel::download(new EleveParentsExport, 'relations-eleves-parents-' . date('Y-m-d') . '.xlsx');
    }

    /**
     * Obtenir les statistiques pour les exports.
     */
    private function getExportStats()
    {
        return [
            'total_relations' => EleveParent::count(),
            'total_eleves' => Eleve::count(),
            'total_parents' => ParentEleve::count(),
            'eleves_avec_parents' => Eleve::has('parents')->count(),
            'parents_avec_eleves' => ParentEleve::has('eleves')->count(),
            'repartition_lien' => EleveParent::select('lien_parental')
                ->selectRaw('count(*) as total')
                ->groupBy('lien_parental')
                ->get()
                ->pluck('total', 'lien_parental')
                ->toArray()
        ];
    }

}