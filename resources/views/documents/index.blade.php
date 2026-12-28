@extends('layouts.app')
@section('title', 'Documents')

@php
    $champ = 'w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white';
    $poids = fn (int $octets) => $octets >= 1048576 ? number_format($octets / 1048576, 1, ',', ' ') . ' Mo' : max(1, (int) round($octets / 1024)) . ' Ko';
@endphp

@section('content')
<div class="space-y-6" x-data="{ envoi: @js($errors->has('fichier') || $errors->has('titre')) }">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <p class="max-w-2xl text-sm text-gray-700 dark:text-gray-300">Courriers, tableaux, budgets : les documents Word, Excel et PowerPoint de l'école, modifiables ici sans installer de logiciel. Chaque enregistrement garde l'ancienne version.</p>
        <div class="flex flex-wrap gap-2">
            @foreach (\App\Services\DocumentService::NOUVEAUX as $modele => [$nom, $ext])
                <form method="POST" action="{{ route('documents.nouveau') }}">
                    @csrf
                    <input type="hidden" name="modele" value="{{ $modele }}">
                    <button class="{{ \App\Support\Ui::bouton($loop->first ? 'principal' : 'secondaire') }}" @if ($modele === 'courrier') title="Document Word avec le logo, le nom et les coordonnées de l'école" @endif>
                        @include('documents._icone', ['extension' => $ext, 'taille' => 'h-5 w-5 !text-[10px] !rounded'])
                        {{ ['courrier' => 'Nouveau courrier', 'docx' => 'Nouveau document', 'xlsx' => 'Nouveau classeur'][$modele] }}
                    </button>
                </form>
            @endforeach
            <button type="button" @click="envoi = !envoi" class="{{ \App\Support\Ui::bouton('secondaire') }} inline-flex items-center gap-2 rounded-full text-sm font-medium">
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
        <div>
            <label for="fichier" class="block mb-1 text-sm font-semibold text-gray-700">Fichier (.docx, .xlsx, .pptx)</label>
            <input id="fichier" name="fichier" type="file" required accept=".docx,.xlsx,.pptx" class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-full file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-primary-700 dark:file:bg-primary-500/15 dark:file:text-primary-200">
            @error('fichier')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="titre" class="block mb-1 text-sm font-semibold text-gray-700">Titre <span class="font-normal text-gray-600">(facultatif)</span></label>
            <input id="titre" name="titre" maxlength="150" value="{{ old('titre') }}" placeholder="Nom du fichier par défaut" class="{{ $champ }}">
            @error('titre')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <button class="{{ \App\Support\Ui::bouton() }} rounded-full text-sm font-medium">Ajouter</button>
    </form>

    <form method="GET" class="flex flex-wrap items-center gap-3">
        <input name="q" value="{{ $recherche }}" placeholder="Rechercher un document" class="w-full sm:w-72 px-4 py-2.5 border border-gray-300 rounded-full text-sm text-gray-900 bg-white">
        <div class="flex gap-1 text-sm">
            @foreach (['' => 'Tous'] + collect(\App\Models\Document::TYPES)->map(fn ($t) => $t[0])->all() as $valeur => $libelle)
                <a href="{{ request()->fullUrlWithQuery(['type' => $valeur ?: null, 'page' => null]) }}"
                   class="rounded-full px-3 py-1.5 {{ (string) request('type') === (string) $valeur ? 'bg-primary-50 font-semibold text-primary-700 dark:bg-primary-500/15 dark:text-primary-200' : 'text-gray-600 hover:bg-gray-100' }}">{{ $libelle }}</a>
            @endforeach
        </div>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <ul class="divide-y divide-gray-100 dark:divide-white/5">
            @forelse ($documents as $document)
                <li class="flex flex-wrap items-center gap-4 px-5 py-3.5 sm:flex-nowrap">
                    @include('documents._icone', ['extension' => $document->extension])
                    <div class="min-w-0 flex-1">
                        <a href="{{ $disponible ? route('documents.editeur', $document) : route('documents.show', $document) }}" class="block truncate font-semibold text-gray-900 hover:text-primary-700 dark:hover:text-primary-300">{{ $document->titre }}</a>
                        <p class="text-xs text-gray-600">
                            {{ $document->nomType() }} · {{ $poids($document->taille) }} · modifié {{ $document->updated_at->locale('fr')->diffForHumans() }}@if ($document->modifiePar) par {{ $document->modifiePar->name }}@endif
                            @if ($document->version > 1) · version {{ $document->version }}@endif
                        </p>
                    </div>
                    <div class="flex w-full items-center gap-1 sm:w-auto">
                        @if ($disponible)
                            <a href="{{ route('documents.editeur', $document) }}" class="{{ \App\Support\Ui::bouton('principal', 'petit') }} rounded-full text-xs font-medium">Modifier</a>
                        @endif
                        <a href="{{ route('documents.telecharger', $document) }}" class="{{ \App\Support\Ui::bouton('discret', 'petit') }} rounded-full text-xs font-medium">Télécharger</a>
                        <a href="{{ route('documents.show', $document) }}" class="{{ \App\Support\Ui::bouton('discret', 'petit') }} rounded-full text-xs font-medium">Détails</a>
                    </div>
                </li>
            @empty
                <li class="px-5 py-14 text-center">
                    <p class="font-semibold text-gray-900">{{ $recherche !== '' || request('type') ? 'Aucun document ne correspond.' : 'Aucun document pour le moment.' }}</p>
                    @if ($recherche === '' && !request('type'))
                        <p class="mt-1 text-sm text-gray-600">Créez un document ou un classeur, ou envoyez un fichier depuis votre ordinateur.</p>
                    @endif
                </li>
            @endforelse
        </ul>
    </div>
    {{ $documents->links() }}
</div>
@endsection
