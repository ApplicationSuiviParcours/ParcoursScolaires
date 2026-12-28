@extends('layouts.app')
@section('title', 'Documents')

@php
    $poids = fn (int $octets) => $octets >= 1048576 ? number_format($octets / 1048576, 1, ',', ' ') . ' Mo' : max(1, (int) round($octets / 1024)) . ' Ko';
    $utilisateur = auth()->user();
    $lienDossier = fn ($valeur) => route('documents.index', array_filter(['dossier' => $valeur, 'q' => $recherche ?: null, 'type' => request('type')]));
    $classeDossier = fn (bool $actif) => 'flex items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm whitespace-nowrap ' . ($actif
        ? 'bg-primary-50 font-semibold text-primary-700 dark:bg-primary-500/15 dark:text-primary-200'
        : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5');
    $titrePage = $dossier?->nom ?? ($sansDossier ? 'Sans dossier' : 'Tous les documents');
    $optionsDossiers = $dossiers->map(fn ($d) => ['id' => $d->id, 'nom' => $d->nom])->values();
    $menuItem = 'flex w-full items-center gap-2.5 rounded-md px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-white/10';
@endphp

@section('content')
<div class="space-y-6"
     x-data="{
         envoi: @js($errors->has('fichier')),
         dialogue: @js($errors->dossier->any() ? 'dossier' : null),
         doc: { id: null, titre: '', dossier: '' },
         dossierEdite: null,
         nomDossier: @js(old('nom', '')),
         adresse(modele) { return modele.replace('__ID__', this.doc.id); },
         ouvrir(type, doc) { this.doc = doc; this.dialogue = type; this.$nextTick(() => this.$refs['champ_' + type]?.focus()); },
     }"
     @keydown.escape.window="dialogue = null">

    <div class="flex flex-wrap items-start justify-between gap-4">
        <p class="max-w-2xl text-sm text-gray-700 dark:text-gray-300">Courriers, tableaux, budgets : les documents Word, Excel et PowerPoint de l'école, modifiables ici sans installer de logiciel. Chaque enregistrement garde l'ancienne version.</p>
        <div class="flex flex-wrap gap-2">
            @foreach (\App\Services\DocumentService::NOUVEAUX as $modele => [$nom, $ext])
                <form method="POST" action="{{ route('documents.nouveau') }}">
                    @csrf
                    <input type="hidden" name="modele" value="{{ $modele }}">
                    @if ($dossier)<input type="hidden" name="dossier_id" value="{{ $dossier->id }}">@endif
                    <button class="{{ \App\Support\Ui::bouton($loop->first ? 'principal' : 'secondaire') }}" @if ($modele === 'courrier') title="Document Word avec le logo, le nom et les coordonnées de l'école" @endif>
                        @include('documents._icone', ['extension' => $ext, 'taille' => 'h-5 w-5 !text-[10px] !rounded'])
                        {{ ['courrier' => 'Nouveau courrier', 'docx' => 'Nouveau document', 'xlsx' => 'Nouveau classeur'][$modele] }}
                    </button>
                </form>
            @endforeach
            <button type="button" @click="envoi = !envoi" class="{{ \App\Support\Ui::bouton('secondaire') }}">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Envoyer un fichier
            </button>
        </div>
    </div>

    @unless ($disponible)
        <x-ui.alerte type="info">L'éditeur OnlyOffice n'est pas encore installé : les documents peuvent être ajoutés et téléchargés, la modification dans GEST'PARC arrivera avec son installation.</x-ui.alerte>
    @endunless

    <form x-show="envoi" x-cloak method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6 grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
        @csrf
        @if ($dossier)<input type="hidden" name="dossier_id" value="{{ $dossier->id }}">@endif
        <div>
            <label for="fichier" class="block mb-1 text-sm font-semibold text-gray-700">Fichier (.docx, .xlsx, .pptx)</label>
            <input id="fichier" name="fichier" type="file" required accept=".docx,.xlsx,.pptx" class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-full file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-primary-700 dark:file:bg-primary-500/15 dark:file:text-primary-200">
            @error('fichier')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="titre" class="block mb-1 text-sm font-semibold text-gray-700">Titre <span class="font-normal text-gray-600">(facultatif)</span></label>
            <input id="titre" name="titre" maxlength="150" value="{{ old('titre') }}" placeholder="Nom du fichier par défaut" class="{{ \App\Support\Ui::CHAMP }} py-2.5">
        </div>
        <button class="{{ \App\Support\Ui::bouton() }}">Ajouter{{ $dossier ? ' dans « ' . \Illuminate\Support\Str::limit($dossier->nom, 20) . ' »' : '' }}</button>
    </form>

    <div class="grid gap-6 lg:grid-cols-[14rem_minmax(0,1fr)]">
        {{-- Dossiers : colonne à gauche sur grand écran, bandeau qui défile sur téléphone --}}
        <nav aria-label="Dossiers" class="min-w-0">
            <div class="-mx-1 flex gap-1 overflow-x-auto px-1 pb-1 lg:flex-col lg:overflow-visible">
                <a href="{{ $lienDossier(null) }}" class="{{ $classeDossier(!$dossier && !$sansDossier) }}"><span>Tous</span><span class="text-xs text-gray-500">{{ $total }}</span></a>
                @foreach ($dossiers as $d)
                    <a href="{{ $lienDossier($d->id) }}" class="{{ $classeDossier($dossier?->id === $d->id) }}">
                        <span class="flex min-w-0 items-center gap-2">
                            <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg>
                            <span class="truncate">{{ $d->nom }}</span>
                        </span>
                        <span class="text-xs text-gray-500">{{ $d->documents_count }}</span>
                    </a>
                @endforeach
                @if ($dossiers->isNotEmpty())
                    <a href="{{ $lienDossier('aucun') }}" class="{{ $classeDossier($sansDossier) }}"><span>Sans dossier</span><span class="text-xs text-gray-500">{{ $nombreSansDossier }}</span></a>
                @endif
                <button type="button" @click="dossierEdite = null; nomDossier = ''; dialogue = 'dossier'; $nextTick(() => $refs.champ_dossier.focus())"
                        class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium whitespace-nowrap text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-500/10">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    Nouveau dossier
                </button>
            </div>
        </nav>

        <div class="min-w-0 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-2">
                    <h2 class="truncate text-lg font-bold text-gray-900">{{ $titrePage }}</h2>
                    @if ($dossier)
                        <button type="button" @click="dossierEdite = {{ $dossier->id }}; nomDossier = @js($dossier->nom); dialogue = 'dossier'; $nextTick(() => $refs.champ_dossier.select())"
                                class="rounded-full px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-white/10">Renommer</button>
                        <form method="POST" action="{{ route('documents.dossiers.destroy', $dossier) }}" onsubmit="return confirm('Supprimer le dossier « {{ addslashes($dossier->nom) }} » ? Ses documents ne sont pas supprimés : ils iront dans « Sans dossier ».')">
                            @csrf
                            @method('DELETE')
                            <button class="rounded-full px-2.5 py-1 text-xs font-medium text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">Supprimer le dossier</button>
                        </form>
                    @endif
                </div>
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    @if ($dossier)<input type="hidden" name="dossier" value="{{ $dossier->id }}">@elseif ($sansDossier)<input type="hidden" name="dossier" value="aucun">@endif
                    <input name="q" value="{{ $recherche }}" placeholder="Rechercher" aria-label="Rechercher un document" class="w-full sm:w-56 px-4 py-2 border border-gray-300 rounded-full text-sm text-gray-900 bg-white">
                    <div class="flex gap-1 text-sm">
                        @foreach (['' => 'Tous'] + collect(\App\Models\Document::TYPES)->map(fn ($t) => $t[0])->all() as $valeur => $libelle)
                            <a href="{{ request()->fullUrlWithQuery(['type' => $valeur ?: null, 'page' => null]) }}"
                               class="rounded-full px-3 py-1.5 {{ (string) request('type') === (string) $valeur ? 'bg-primary-50 font-semibold text-primary-700 dark:bg-primary-500/15 dark:text-primary-200' : 'text-gray-600 hover:bg-gray-100' }}">{{ $libelle }}</a>
                        @endforeach
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                <ul class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($documents as $document)
                        @php
                            $ouvrir = $disponible ? route('documents.editeur', $document) : route('documents.show', $document);
                            $infos = ['id' => $document->id, 'titre' => $document->titre, 'dossier' => (string) ($document->dossier_id ?? '')];
                        @endphp
                        <li class="group relative flex items-center gap-4 px-4 py-3 hover:bg-gray-50 sm:px-5 dark:hover:bg-white/[0.03]">
                            @include('documents._icone', ['extension' => $document->extension])
                            <div class="min-w-0 flex-1">
                                <a href="{{ $ouvrir }}" class="flex items-center gap-2 font-semibold text-gray-900 after:absolute after:inset-0 hover:text-primary-700 dark:hover:text-primary-300">
                                    <span class="truncate">{{ $document->titre }}</span>
                                    @if ($document->prive)
                                        <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-700 dark:bg-white/10 dark:text-gray-300" title="Visible seulement par vous">
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                            Privé
                                        </span>
                                    @endif
                                </a>
                                <p class="truncate text-xs text-gray-600">
                                    {{ $document->nomType() }} · {{ $poids($document->taille) }} · modifié {{ $document->updated_at->locale('fr')->diffForHumans() }}@if ($document->modifiePar) par {{ $document->modifiePar->name }}@endif
                                    @if (!$dossier && $document->dossier) · {{ $document->dossier->nom }}@endif
                                </p>
                            </div>

                            {{-- Menu ⋯ : au-dessus du lien qui couvre la ligne --}}
                            <div class="relative" :class="menu ? 'z-30' : 'z-10'" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape="menu = false">
                                <button type="button" @click="menu = !menu" :aria-expanded="menu" aria-label="Actions pour {{ $document->titre }}"
                                        class="flex h-9 w-9 items-center justify-center rounded-full text-gray-500 hover:bg-gray-200 hover:text-gray-900 dark:hover:bg-white/10 dark:hover:text-white">
                                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M5 10a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm6.5 0a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM18 10a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/></svg>
                                </button>
                                <div x-show="menu" x-cloak x-transition.opacity class="absolute right-0 z-30 mt-1 w-56 rounded-lg bg-white p-1 shadow-lg ring-1 ring-black/5 dark:ring-white/10">
                                    @if ($disponible)<a href="{{ route('documents.editeur', $document) }}" class="{{ $menuItem }}">Modifier</a>@endif
                                    <a href="{{ route('documents.telecharger', $document) }}" class="{{ $menuItem }}">Télécharger</a>
                                    <button type="button" @click="menu = false; ouvrir('renommer', @js($infos))" class="{{ $menuItem }}">Renommer</button>
                                    <button type="button" @click="menu = false; ouvrir('deplacer', @js($infos))" class="{{ $menuItem }}">Ranger dans un dossier</button>
                                    @if ($document->cree_par === $utilisateur->id)
                                        <form method="POST" action="{{ route('documents.confidentialite', $document) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="prive" value="{{ $document->prive ? 0 : 1 }}">
                                            <button class="{{ $menuItem }}">{{ $document->prive ? 'Partager avec l\'équipe' : 'Rendre privé' }}</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('documents.show', $document) }}" class="{{ $menuItem }}">Détails et versions</a>
                                    @if ($utilisateur->isAdmin())
                                        <form method="POST" action="{{ route('documents.destroy', $document) }}" onsubmit="return confirm('Supprimer définitivement ce document et toutes ses versions ?')" class="mt-1 border-t border-gray-100 pt-1 dark:border-white/10">
                                            @csrf
                                            @method('DELETE')
                                            <button class="{{ $menuItem }} !text-red-700 hover:!bg-red-50 dark:!text-red-400 dark:hover:!bg-red-500/10">Supprimer</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-14 text-center">
                            @if ($recherche !== '' || request('type'))
                                <p class="font-semibold text-gray-900">Aucun document ne correspond.</p>
                            @elseif ($dossier)
                                <p class="font-semibold text-gray-900">Ce dossier est vide.</p>
                                <p class="mt-1 text-sm text-gray-600">Créez un document ici, ou rangez-y un document avec le menu ⋯.</p>
                            @else
                                <p class="font-semibold text-gray-900">Aucun document pour le moment.</p>
                                <p class="mt-1 text-sm text-gray-600">Créez un courrier, un document ou un classeur, ou envoyez un fichier depuis votre ordinateur.</p>
                            @endif
                        </li>
                    @endforelse
                </ul>
            </div>
            {{ $documents->links() }}
        </div>
    </div>

    {{-- Petites fenêtres : renommer, ranger, dossier --}}
    <div x-show="dialogue" x-cloak class="fixed inset-0 z-[900] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/50" @click="dialogue = null" aria-hidden="true"></div>

        <form x-show="dialogue === 'renommer'" method="POST" :action="adresse(@js(route('documents.renommer', '__ID__')))" class="relative w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
            @csrf
            @method('PATCH')
            <h3 class="text-base font-bold text-gray-900">Renommer le document</h3>
            <label for="nouveau-titre" class="mt-4 block mb-1 text-sm font-semibold text-gray-700">Titre</label>
            <input id="nouveau-titre" x-ref="champ_renommer" name="titre" required maxlength="150" x-model="doc.titre" class="{{ \App\Support\Ui::CHAMP }} py-2.5">
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" @click="dialogue = null" class="{{ \App\Support\Ui::bouton('secondaire') }}">Annuler</button>
                <button class="{{ \App\Support\Ui::bouton() }}">Renommer</button>
            </div>
        </form>

        <form x-show="dialogue === 'deplacer'" method="POST" :action="adresse(@js(route('documents.deplacer', '__ID__')))" class="relative w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
            @csrf
            @method('PATCH')
            <h3 class="text-base font-bold text-gray-900">Ranger dans un dossier</h3>
            <p class="mt-1 truncate text-sm text-gray-600" x-text="doc.titre"></p>
            @if ($dossiers->isEmpty())
                <p class="mt-4 text-sm text-gray-700">Aucun dossier pour le moment. Créez-en un avec « Nouveau dossier ».</p>
            @else
                <label for="dossier-cible" class="mt-4 block mb-1 text-sm font-semibold text-gray-700">Dossier</label>
                <select id="dossier-cible" x-ref="champ_deplacer" name="dossier_id" x-model="doc.dossier" class="{{ \App\Support\Ui::CHAMP }} py-2.5">
                    <option value="">Sans dossier</option>
                    @foreach ($optionsDossiers as $option)<option value="{{ $option['id'] }}">{{ $option['nom'] }}</option>@endforeach
                </select>
            @endif
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" @click="dialogue = null" class="{{ \App\Support\Ui::bouton('secondaire') }}">Annuler</button>
                @if ($dossiers->isNotEmpty())<button class="{{ \App\Support\Ui::bouton() }}">Ranger</button>@endif
            </div>
        </form>

        <form x-show="dialogue === 'dossier'" method="POST" :action="dossierEdite ? @js(route('documents.dossiers.update', '__ID__')).replace('__ID__', dossierEdite) : @js(route('documents.dossiers.store'))" class="relative w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
            @csrf
            <template x-if="dossierEdite"><input type="hidden" name="_method" value="PATCH"></template>
            <h3 class="text-base font-bold text-gray-900" x-text="dossierEdite ? 'Renommer le dossier' : 'Nouveau dossier'"></h3>
            <label for="nom-dossier" class="mt-4 block mb-1 text-sm font-semibold text-gray-700">Nom</label>
            <input id="nom-dossier" x-ref="champ_dossier" name="nom" required maxlength="80" x-model="nomDossier" placeholder="Par exemple : Administration, Finances, Pédagogie" class="{{ \App\Support\Ui::CHAMP }} py-2.5">
            @error('nom', 'dossier')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" @click="dialogue = null" class="{{ \App\Support\Ui::bouton('secondaire') }}">Annuler</button>
                <button class="{{ \App\Support\Ui::bouton() }}" x-text="dossierEdite ? 'Renommer' : 'Créer'"></button>
            </div>
        </form>
    </div>
</div>
@endsection
