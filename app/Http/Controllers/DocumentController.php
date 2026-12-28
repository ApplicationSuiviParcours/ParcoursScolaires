<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Documents de l'école (administrateur et comptable) : liste, envoi, création, modification avec OnlyOffice. */
class DocumentController extends Controller
{
    public function __construct(private DocumentService $documents)
    {
    }

    public function index(Request $request): View
    {
        $recherche = trim((string) $request->query('q'));

        $liste = Document::query()->with('modifiePar:id,name')
            ->when($recherche !== '', fn ($q) => $q->where('titre', 'like', '%' . addcslashes($recherche, '%_\\') . '%'))
            ->when(array_key_exists((string) $request->query('type'), Document::TYPES), fn ($q) => $q->where('extension', $request->query('type')))
            ->latest('updated_at')->paginate(20)->withQueryString();

        return view('documents.index', ['documents' => $liste, 'recherche' => $recherche, 'disponible' => $this->documents->disponible()]);
    }

    /** Nouveau courrier à en-tête, document ou classeur, ouvert tout de suite dans l'éditeur. */
    public function nouveau(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'modele' => ['required', Rule::in(array_keys(DocumentService::NOUVEAUX))],
            'titre' => ['nullable', 'string', 'max:150'],
        ]);

        $titre = trim((string) ($donnees['titre'] ?? '')) ?: DocumentService::NOUVEAUX[$donnees['modele']][0] . ' du ' . now()->format('d/m/Y');
        $document = $this->documents->creerVide($titre, $donnees['modele'], $request->user());

        return $this->documents->disponible()
            ? redirect()->route('documents.editeur', $document)
            : redirect()->route('documents.index')->with('success', "« {$document->titre} » est créé.");
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'fichier' => ['required', 'file', 'extensions:' . implode(',', array_keys(Document::TYPES)), 'max:' . config('onlyoffice.taille_max')],
            'titre' => ['nullable', 'string', 'max:150'],
        ], [
            'fichier.required' => 'Choisissez un fichier.',
            'fichier.uploaded' => 'Le fichier n\'a pas pu être envoyé : il est sans doute trop lourd.',
            'fichier.extensions' => 'Le fichier doit être un document Word (.docx), Excel (.xlsx) ou PowerPoint (.pptx).',
            'fichier.max' => 'Le fichier ne doit pas dépasser ' . intdiv(config('onlyoffice.taille_max'), 1024) . ' Mo.',
        ]);

        // Les fichiers Office modernes sont des archives ZIP
        $debut = (string) file_get_contents($request->file('fichier')->getRealPath(), false, null, 0, 4);
        if ($debut !== "PK\x03\x04") {
            throw ValidationException::withMessages(['fichier' => 'Ce fichier est illisible ou n\'est pas un vrai document Office.']);
        }

        $document = $this->documents->envoyer($request->file('fichier'), $request->input('titre'), $request->user());

        return redirect()->route('documents.index')->with('success', "« {$document->titre} » est ajouté aux documents.");
    }

    public function show(Document $document): View
    {
        $document->load(['versions.modifiePar:id,name', 'auteur:id,name', 'modifiePar:id,name']);

        return view('documents.show', ['document' => $document, 'disponible' => $this->documents->disponible()]);
    }

    public function editeur(Request $request, Document $document): View|RedirectResponse
    {
        if (!$this->documents->disponible()) {
            return redirect()->route('documents.index')->with('error', 'L\'éditeur OnlyOffice n\'est pas encore installé : le document peut seulement être téléchargé.');
        }

        return view('documents.editeur', [
            'document' => $document,
            'configuration' => $this->documents->configurationEditeur($document, $request->user()),
            'script' => config('onlyoffice.url') . '/web-apps/apps/api/documents/api.js',
        ]);
    }

    public function renommer(Request $request, Document $document): RedirectResponse
    {
        $donnees = $request->validate(['titre' => ['required', 'string', 'max:150']]);
        $document->update(['titre' => trim($donnees['titre'])]);

        return back()->with('success', 'Document renommé.');
    }

    public function telecharger(Document $document): StreamedResponse
    {
        return Storage::disk(DocumentService::DISQUE)->download($document->chemin, $document->nomFichier());
    }

    public function telechargerVersion(Document $document, DocumentVersion $version): StreamedResponse
    {
        abort_unless($version->document_id === $document->id, 404);

        return Storage::disk(DocumentService::DISQUE)->download($version->chemin, $document->nomFichier($version->version));
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $titre = $document->titre;
        $this->documents->supprimer($document);

        return redirect()->route('documents.index')->with('success', "« $titre » est supprimé, avec ses anciennes versions.");
    }
}
