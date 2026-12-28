<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentDossier;
use App\Models\DocumentVersion;
use App\Services\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Documents de l'école (administrateur et comptable) : liste par dossier, envoi, création,
 * modification avec OnlyOffice. Un document privé n'est visible que par son auteur.
 */
class DocumentController extends Controller
{
    public function __construct(private DocumentService $documents)
    {
    }

    public function index(Request $request): View
    {
        $utilisateur = $request->user();
        $recherche = trim((string) $request->query('q'));
        $dossiers = DocumentDossier::query()->orderBy('nom')
            ->withCount(['documents' => fn ($q) => $q->visiblesPour($utilisateur)])->get();

        // Dossier affiché : un dossier de l'école, « sans dossier », ou tous
        $filtre = (string) $request->query('dossier');
        $dossier = ctype_digit($filtre) ? $dossiers->firstWhere('id', (int) $filtre) : null;
        $sansDossier = $filtre === 'aucun';

        $liste = Document::query()->visiblesPour($utilisateur)->with(['modifiePar:id,name', 'dossier:id,nom'])
            ->when($dossier, fn ($q) => $q->where('dossier_id', $dossier->id))
            ->when($sansDossier, fn ($q) => $q->whereNull('dossier_id'))
            ->when($recherche !== '', fn ($q) => $q->where('titre', 'like', '%' . addcslashes($recherche, '%_\\') . '%'))
            ->when(array_key_exists((string) $request->query('type'), Document::TYPES), fn ($q) => $q->where('extension', $request->query('type')))
            ->latest('updated_at')->paginate(\App\Support\Pagination::parPage())->withQueryString();

        return view('documents.index', [
            'documents' => $liste,
            'dossiers' => $dossiers,
            'dossier' => $dossier,
            'sansDossier' => $sansDossier,
            'total' => Document::query()->visiblesPour($utilisateur)->count(),
            'nombreSansDossier' => Document::query()->visiblesPour($utilisateur)->whereNull('dossier_id')->count(),
            'recherche' => $recherche,
            'disponible' => $this->documents->disponible(),
        ]);
    }

    /** Nouveau courrier à en-tête, document ou classeur, ouvert tout de suite dans l'éditeur. */
    public function nouveau(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'modele' => ['required', Rule::in(array_keys(DocumentService::NOUVEAUX))],
            'titre' => ['nullable', 'string', 'max:150'],
            'dossier_id' => ['nullable', 'integer', 'exists:document_dossiers,id'],
        ]);

        $titre = trim((string) ($donnees['titre'] ?? '')) ?: DocumentService::NOUVEAUX[$donnees['modele']][0] . ' du ' . now()->format('d/m/Y');
        $document = $this->documents->creerVide($titre, $donnees['modele'], $request->user(), $donnees['dossier_id'] ?? null);

        return $this->documents->disponible()
            ? redirect()->route('documents.editeur', $document)
            : redirect()->route('documents.index', $this->filtre($document))->with('success', "« {$document->titre} » est créé.");
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'fichier' => ['required', 'file', 'extensions:' . implode(',', array_keys(Document::TYPES)), 'max:' . config('onlyoffice.taille_max')],
            'titre' => ['nullable', 'string', 'max:150'],
            'dossier_id' => ['nullable', 'integer', 'exists:document_dossiers,id'],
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

        $document = $this->documents->envoyer($request->file('fichier'), $request->input('titre'), $request->user(), $donnees['dossier_id'] ?? null);

        return redirect()->route('documents.index', $this->filtre($document))->with('success', "« {$document->titre} » est ajouté aux documents.");
    }

    public function show(Request $request, Document $document): View
    {
        $this->verifierAcces($request, $document);
        $document->load(['versions.modifiePar:id,name', 'auteur:id,name', 'modifiePar:id,name', 'dossier:id,nom']);

        return view('documents.show', ['document' => $document, 'disponible' => $this->documents->disponible()]);
    }

    public function editeur(Request $request, Document $document): View|RedirectResponse
    {
        $this->verifierAcces($request, $document);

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
        $this->verifierAcces($request, $document);
        $donnees = $request->validate(['titre' => ['required', 'string', 'max:150']]);
        $document->update(['titre' => trim($donnees['titre'])]);

        return back()->with('success', 'Document renommé.');
    }

    public function deplacer(Request $request, Document $document): RedirectResponse
    {
        $this->verifierAcces($request, $document);
        $donnees = $request->validate(['dossier_id' => ['nullable', 'integer', 'exists:document_dossiers,id']]);
        $document->update(['dossier_id' => $donnees['dossier_id'] ?? null]);
        $nom = $document->refresh()->dossier?->nom;

        return back()->with('success', $nom ? "« {$document->titre} » est rangé dans « $nom »." : "« {$document->titre} » est sorti de son dossier.");
    }

    /** Privé (visible seulement par son auteur) ou partagé avec l'équipe : seul l'auteur décide. */
    public function confidentialite(Request $request, Document $document): RedirectResponse
    {
        $this->verifierAcces($request, $document);
        abort_unless($document->cree_par === $request->user()->id, 403);
        $prive = $request->boolean('prive');
        $document->update(['prive' => $prive]);

        return back()->with('success', $prive ? "« {$document->titre} » est maintenant privé : vous seul le voyez." : "« {$document->titre} » est partagé avec l'équipe.");
    }

    public function telecharger(Request $request, Document $document): StreamedResponse
    {
        $this->verifierAcces($request, $document);

        return Storage::disk(DocumentService::DISQUE)->download($document->chemin, $document->nomFichier());
    }

    public function telechargerVersion(Request $request, Document $document, DocumentVersion $version): StreamedResponse
    {
        $this->verifierAcces($request, $document);
        abort_unless($version->document_id === $document->id, 404);

        return Storage::disk(DocumentService::DISQUE)->download($version->chemin, $document->nomFichier($version->version));
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        $this->verifierAcces($request, $document);
        abort_unless($request->user()->isAdmin(), 403);
        $titre = $document->titre;
        $filtre = $this->filtre($document);
        $this->documents->supprimer($document);

        return redirect()->route('documents.index', $filtre)->with('success', "« $titre » est supprimé, avec ses anciennes versions.");
    }

    // ------------------------------------------------------------------ dossiers

    public function creerDossier(Request $request): RedirectResponse
    {
        $dossier = DocumentDossier::create(['nom' => $this->nomDossier($request)]);

        return redirect()->route('documents.index', ['dossier' => $dossier->id])->with('success', "Dossier « {$dossier->nom} » créé.");
    }

    public function renommerDossier(Request $request, DocumentDossier $dossier): RedirectResponse
    {
        $dossier->update(['nom' => $this->nomDossier($request, $dossier)]);

        return redirect()->route('documents.index', ['dossier' => $dossier->id])->with('success', 'Dossier renommé.');
    }

    /** Les documents du dossier ne sont pas supprimés : ils reviennent dans « Sans dossier ». */
    public function supprimerDossier(DocumentDossier $dossier): RedirectResponse
    {
        $nom = $dossier->nom;
        $dossier->documents()->update(['dossier_id' => null]);
        $dossier->delete();

        return redirect()->route('documents.index')->with('success', "Dossier « $nom » supprimé. Ses documents sont dans « Sans dossier ».");
    }

    private function nomDossier(Request $request, ?DocumentDossier $dossier = null): string
    {
        $request->merge(['nom' => trim((string) $request->input('nom'))]);

        return $request->validateWithBag('dossier', [
            'nom' => ['required', 'string', 'max:80', Rule::unique('document_dossiers', 'nom')
                ->where('etablissement_id', $request->user()->etablissement_id)->ignore($dossier?->id)],
        ], [
            'nom.required' => 'Donnez un nom au dossier.',
            'nom.unique' => 'Un dossier porte déjà ce nom.',
        ])['nom'];
    }

    /** Un document privé d'un autre compte n'existe pas pour ce compte. */
    private function verifierAcces(Request $request, Document $document): void
    {
        abort_unless($document->visiblePour($request->user()), 404);
    }

    /** @return array<string, int> */
    private function filtre(Document $document): array
    {
        return $document->dossier_id ? ['dossier' => $document->dossier_id] : [];
    }
}
