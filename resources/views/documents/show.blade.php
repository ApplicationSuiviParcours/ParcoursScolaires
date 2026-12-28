@extends('layouts.app')
@section('title', $document->titre)

@php
    $poids = fn (int $octets) => $octets >= 1048576 ? number_format($octets / 1048576, 1, ',', ' ') . ' Mo' : max(1, (int) round($octets / 1024)) . ' Ko';
@endphp

@section('content')
<div class="max-w-3xl space-y-6">
    <a href="{{ route('documents.index', $document->dossier_id ? ['dossier' => $document->dossier_id] : []) }}" class="inline-flex items-center gap-1 text-sm text-gray-600 hover:text-gray-900">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        {{ $document->dossier ? 'Retour au dossier « ' . $document->dossier->nom . ' »' : 'Retour aux documents' }}
    </a>

    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6">
        <div class="flex flex-wrap items-start gap-4">
            @include('documents._icone', ['extension' => $document->extension, 'taille' => 'h-12 w-12'])
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-bold text-gray-900 break-words">{{ $document->titre }}</h2>
                <p class="mt-0.5 text-sm text-gray-600">{{ $document->nomType() }} · {{ $poids($document->taille) }} · version {{ $document->version }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($disponible)<a href="{{ route('documents.editeur', $document) }}" class="{{ \App\Support\Ui::bouton() }}">Modifier</a>@endif
                <a href="{{ route('documents.telecharger', $document) }}" class="{{ \App\Support\Ui::bouton('secondaire') }}">Télécharger</a>
            </div>
        </div>

        <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="text-gray-600">Créé</dt><dd class="font-medium text-gray-900">{{ $document->created_at->format('d/m/Y à H:i') }}@if ($document->auteur) par {{ $document->auteur->name }}@endif</dd></div>
            <div><dt class="text-gray-600">Dernière modification</dt><dd class="font-medium text-gray-900">{{ $document->updated_at->format('d/m/Y à H:i') }}@if ($document->modifiePar) par {{ $document->modifiePar->name }}@endif</dd></div>
            <div><dt class="text-gray-600">Dossier</dt><dd class="font-medium text-gray-900">{{ $document->dossier?->nom ?? 'Sans dossier' }}</dd></div>
            <div>
                <dt class="text-gray-600">Visible par</dt>
                <dd class="flex flex-wrap items-center gap-2 font-medium text-gray-900">
                    {{ $document->prive ? 'Vous seulement (privé)' : "Toute l'équipe (administration et comptabilité)" }}
                    @if ($document->cree_par === auth()->id())
                        <form method="POST" action="{{ route('documents.confidentialite', $document) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="prive" value="{{ $document->prive ? 0 : 1 }}">
                            <button class="text-sm font-medium text-primary-700 hover:underline dark:text-primary-300">{{ $document->prive ? "Partager avec l'équipe" : 'Rendre privé' }}</button>
                        </form>
                    @endif
                </dd>
            </div>
        </dl>

        <form method="POST" action="{{ route('documents.renommer', $document) }}" class="mt-6 flex flex-wrap items-end gap-3">
            @csrf
            @method('PATCH')
            <div class="min-w-0 flex-1">
                <label for="titre" class="block mb-1 text-sm font-semibold text-gray-700">Titre</label>
                <input id="titre" name="titre" required maxlength="150" value="{{ old('titre', $document->titre) }}" class="{{ \App\Support\Ui::CHAMP }}">
                @error('titre')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <button class="{{ \App\Support\Ui::bouton('secondaire') }}">Renommer</button>
        </form>
    </section>

    <section class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="p-5 sm:p-6">
            <h3 class="text-base font-bold text-gray-900">Anciennes versions</h3>
            <p class="mt-1 text-sm text-gray-600">Une version est gardée à chaque enregistrement dans l'éditeur.</p>
        </div>
        <ul class="divide-y divide-gray-100 border-t border-gray-100 dark:divide-white/5 dark:border-white/5">
            @forelse ($document->versions as $version)
                <li class="flex flex-wrap items-center justify-between gap-3 px-5 sm:px-6 py-3 text-sm">
                    <span><span class="font-semibold text-gray-900">Version {{ $version->version }}</span> <span class="text-gray-600">· {{ $version->created_at?->format('d/m/Y à H:i') }} · {{ $poids($version->taille) }}@if ($version->modifiePar) · {{ $version->modifiePar->name }}@endif</span></span>
                    <a href="{{ route('documents.version', [$document, $version]) }}" class="{{ \App\Support\Ui::bouton('discret', 'petit') }}">Télécharger</a>
                </li>
            @empty
                <li class="px-5 sm:px-6 py-6 text-sm text-gray-600">Aucune ancienne version : le document n'a pas encore été modifié.</li>
            @endforelse
        </ul>
    </section>

    @if (auth()->user()->isAdmin())
        <form method="POST" action="{{ route('documents.destroy', $document) }}" onsubmit="return confirm('Supprimer définitivement ce document et toutes ses versions ?')" class="flex justify-end">
            @csrf
            @method('DELETE')
            <button class="{{ \App\Support\Ui::bouton('discret') }} !text-red-700 dark:!text-red-400">Supprimer le document</button>
        </form>
    @endif
</div>
@endsection
