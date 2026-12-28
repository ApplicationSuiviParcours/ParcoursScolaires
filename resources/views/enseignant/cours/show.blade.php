@extends('layouts.app')

@php
    use App\Support\Ui;
    $ouverts = $eleves->reject(fn ($l) => $l['consultations']->isEmpty())->count();
@endphp

@section('title', $cours->titre)
@section('sous-titre', $cours->matiere->nom . ' · ' . $cours->classes->pluck('nom')->implode(', ') . ' · ' . $cours->anneeScolaire->nom)
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('enseignant.cours.index', $cours->estModifiable() ? [] : ['annee' => $cours->annee_scolaire_id])">Mes cours</x-ui.bouton>
    @if($cours->estModifiable())<x-ui.bouton genre="secondaire" :href="route('enseignant.cours.edit', $cours)">Modifier</x-ui.bouton>@endif
    <x-ui.bouton :href="route('cours.fichier', $cours->id)" target="_blank">Ouvrir le PDF</x-ui.bouton>
@endsection

@section('content')
@if($cours->masque_le)
    <x-ui.alerte type="erreur" class="mb-6">Masqué par {{ $cours->masque_par }} : {{ $cours->masque_motif }}</x-ui.alerte>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <x-ui.carte titre="Qui a ouvert le cours" :sous-titre="$ouverts . ' élève(s) sur ' . $eleves->count() . ' · ' . $vues . ' lecture(s) et ' . $telechargements . ' téléchargement(s), parents compris'" serre>
            @if($eleves->isEmpty())
                <x-ui.vide titre="Aucun élève inscrit dans ces classes" />
            @else
                <div class="overflow-x-auto">
                    <table class="{{ Ui::TABLEAU }}">
                        <thead class="{{ Ui::TETE }}"><tr>
                            <th class="{{ Ui::TH }}">Élève</th>
                            <th class="{{ Ui::TH }}">Classe</th>
                            <th class="{{ Ui::TH }}">Première ouverture</th>
                            <th class="{{ Ui::TH }} text-right">Ouvertures</th>
                        </tr></thead>
                        <tbody class="{{ Ui::LIGNES }}">
                            @foreach($eleves as $l)
                                <tr>
                                    <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ $l['eleve']->nom_complet }}</td>
                                    <td class="{{ Ui::TD }}">{{ $l['classe'] }}</td>
                                    <td class="{{ Ui::TD }} {{ $l['consultations']->isEmpty() ? 'text-gray-400' : '' }}">{{ $l['consultations']->min('created_at')?->format('d/m/Y à H:i') ?? 'Pas encore ouvert' }}</td>
                                    <td class="{{ Ui::TD }} text-right tabular-nums">{{ $l['consultations']->count() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.carte>
    </div>

    <div class="space-y-6">
        <x-ui.carte titre="Le cours">
            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between gap-3"><dt class="text-gray-500">État</dt><dd class="text-right">@include('enseignant.cours._etat', ['c' => $cours])</dd></div>
                @if($cours->chapitre)<div class="flex justify-between gap-3"><dt class="text-gray-500">Chapitre</dt><dd class="text-right font-medium text-gray-900 dark:text-white">{{ $cours->chapitre->titre }}</dd></div>@endif
                @if($cours->periode)<div class="flex justify-between gap-3"><dt class="text-gray-500">Période</dt><dd class="text-right font-medium text-gray-900 dark:text-white">{{ $cours->periode }}</dd></div>@endif
                <div class="flex justify-between gap-3"><dt class="text-gray-500">Fichier</dt><dd class="min-w-0 truncate text-right font-medium text-gray-900 dark:text-white" title="{{ $cours->fichier_nom }}">{{ $cours->taille_lisible }}</dd></div>
            </dl>
            @if($cours->description)<p class="mt-4 whitespace-pre-line border-t border-gray-100 pt-4 text-sm text-gray-700 dark:border-white/10 dark:text-gray-300">{{ $cours->description }}</p>@endif
        </x-ui.carte>

        @if($copiePour->isNotEmpty())
            <x-ui.carte titre="Réutiliser ce cours" :sous-titre="'Une copie en brouillon pour les classes choisies, année ' . $copiePour[$copiePour->keys()->first()]->anneeScolaire->nom . '.'">
                <form method="POST" action="{{ route('enseignant.cours.dupliquer', $cours) }}" class="space-y-4">
                    @csrf
                    <div class="flex flex-wrap gap-x-4 gap-y-2">
                        @foreach($copiePour as $a)
                            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" name="classes[]" value="{{ $a->classe_id }}" class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-white/20 dark:bg-white/5"> {{ $a->classe->nom }}</label>
                        @endforeach
                    </div>
                    @error('classes')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    <x-ui.bouton genre="secondaire" type="submit" taille="petit">Dupliquer</x-ui.bouton>
                </form>
            </x-ui.carte>
        @endif

        @if($cours->estModifiable())
            <x-ui.carte titre="Supprimer le cours" sous-titre="Le fichier est supprimé aussi ; les élèves ne le verront plus.">
                <form method="POST" action="{{ route('enseignant.cours.destroy', $cours) }}" onsubmit="return confirm('Supprimer définitivement ce cours et son fichier ?')">
                    @csrf @method('DELETE')
                    <x-ui.bouton genre="danger" type="submit" taille="petit">Supprimer le cours</x-ui.bouton>
                </form>
            </x-ui.carte>
        @endif
    </div>
</div>
@endsection
