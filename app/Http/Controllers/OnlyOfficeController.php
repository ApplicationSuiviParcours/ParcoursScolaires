<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Adresses appelées par le serveur OnlyOffice, pas par un navigateur.
 * Elles sont signées par GEST'PARC ; l'avis d'enregistrement porte en plus un jeton signé par OnlyOffice.
 */
class OnlyOfficeController extends Controller
{
    public function fichier(Document $document): StreamedResponse
    {
        return Storage::disk(DocumentService::DISQUE)->response($document->chemin, $document->nomFichier(), [
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    public function rappel(Request $request, Document $document, DocumentService $documents): JsonResponse
    {
        $traite = $documents->traiterRappel($document, $request->json()->all(), $request->header('Authorization'));

        // OnlyOffice attend {"error": 0} ; une autre valeur lui fait garder le document et réessayer
        return response()->json(['error' => $traite ? 0 : 1], $traite ? 200 : 403);
    }
}
