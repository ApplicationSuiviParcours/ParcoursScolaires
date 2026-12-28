@extends('layouts.app')

@php
    use App\Support\Ui;
    $taux = min(100, $stats['taux_occupation']);
    $inscriptions = $inscriptions->sortBy(fn ($i) => mb_strtolower(($i->eleve?->nom ?? '') . ' ' . ($i->eleve?->prenom ?? '')));
@endphp

@section('title', 'Classe ' . $classe->nom)
@section('sous-titre', collect([$classe->niveau, $classe->serie ? 'série ' . $classe->serie : null, $classe->anneeScolaire?->nom])->filter()->implode(' · '))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.classes.emplois', $classe)">Emploi du temps</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.classes.pdf', $classe)">PDF</x-ui.bouton>
    @include('cartes._bouton', ['adresse' => route('admin.classes.cartes', $classe), 'choix' => route('admin.classes.cartes.choix', $classe), 'libelle' => 'Cartes scolaires', 'classes' => Ui::bouton('secondaire')])
    <x-ui.bouton :href="route('admin.classes.edit', $classe)">Modifier</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Élèves" :valeur="$stats['total_eleves'] . ' / ' . $classe->capacite" :aide="$stats['places_disponibles'] > 0 ? $stats['places_disponibles'] . ' place(s) libre(s)' : 'classe pleine'" :ton="$stats['places_disponibles'] > 0 ? null : 'alerte'" />
    <x-ui.stat libelle="Remplissage" :valeur="$stats['taux_occupation'] . ' %'" />
    <x-ui.stat libelle="Garçons" :valeur="$stats['garcons']" />
    <x-ui.stat libelle="Filles" :valeur="$stats['filles']" />
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <x-ui.tableau>
            <x-slot:outils>
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Élèves inscrits</h2>
                <x-ui.bouton taille="petit" icone="plus" :href="route('admin.inscriptions.create', ['classe_id' => $classe->id])">Inscrire un élève</x-ui.bouton>
            </x-slot:outils>
            <x-slot:tete>
                <th class="{{ Ui::TH }}">Élève</th>
                <th class="{{ Ui::TH }} hidden sm:table-cell">Matricule</th>
                <th class="{{ Ui::TH }} hidden md:table-cell">Inscrit le</th>
                <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
            </x-slot:tete>
            @forelse($inscriptions as $inscription)
                @continue(! $inscription->eleve)
                <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                    <td class="{{ Ui::TD }}">
                        <a href="{{ route('admin.eleves.show', $inscription->eleve) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $inscription->eleve->nom }} {{ $inscription->eleve->prenom }}</a>
                        <p class="text-xs text-gray-500">{{ $inscription->eleve->genre === 'f' ? 'Fille' : 'Garçon' }}</p>
                    </td>
                    <td class="{{ Ui::TD }} hidden sm:table-cell"><span class="font-mono text-xs text-gray-600 dark:text-gray-400">{{ $inscription->eleve->matricule }}</span></td>
                    <td class="{{ Ui::TD }} hidden whitespace-nowrap md:table-cell">{{ $inscription->date_inscription?->format('d/m/Y') }}</td>
                    <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                        <x-ui.action :href="route('admin.eleves.show', $inscription->eleve)" icone="voir" titre="Voir la fiche" />
                        <form method="POST" action="{{ route('admin.inscriptions.toggle-status', $inscription) }}" class="inline" onsubmit="return confirm('Clore l\'inscription de {{ e(addslashes($inscription->eleve->prenom)) }} dans cette classe ?')">
                            @csrf @method('PATCH') <x-ui.action type="submit" icone="activer" titre="Clore l'inscription" danger />
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4"><x-ui.vide titre="Aucun élève inscrit" texte="Inscrivez les élèves depuis cette page ou depuis « Inscriptions »." /></td></tr>
            @endforelse
        </x-ui.tableau>
    </div>

    <div class="space-y-6">
        <x-ui.carte titre="La classe">
            <dl class="space-y-4">
                <x-ui.info libelle="Remplissage">
                    <div class="mt-1 flex items-center gap-3">
                        <div class="h-2 flex-1 rounded-full bg-gray-100 dark:bg-white/10" aria-hidden="true"><div class="h-2 rounded-full {{ $taux >= 100 ? 'bg-red-500' : 'bg-primary-500' }}" style="width: {{ $taux }}%"></div></div>
                        <span class="text-xs tabular-nums text-gray-600 dark:text-gray-400">{{ $stats['taux_occupation'] }} %</span>
                    </div>
                </x-ui.info>
                <x-ui.info libelle="Niveau" :valeur="$classe->niveau" />
                <x-ui.info libelle="Série" :valeur="$classe->serie" />
                <x-ui.info libelle="Année scolaire">
                    {{ $classe->anneeScolaire?->nom ?? '—' }} @if($classe->anneeScolaire?->active)<x-ui.badge couleur="vert" class="ml-1">Active</x-ui.badge>@endif
                </x-ui.info>
            </dl>
        </x-ui.carte>

        @unless($classe->anneeScolaire?->active)
            <x-ui.carte titre="Reprendre pour l'année active" sous-titre="Crée la même classe (nom, niveau, série, capacité) dans l'année en cours, sans les élèves.">
                <form method="POST" action="{{ route('admin.classes.duplicate', $classe) }}">
                    @csrf <x-ui.bouton genre="secondaire" taille="petit" type="submit">Dupliquer la classe</x-ui.bouton>
                </form>
            </x-ui.carte>
        @endunless
    </div>
</div>
@endsection
