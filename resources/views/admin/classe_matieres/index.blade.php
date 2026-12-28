@extends('layouts.app')

@php
    use App\Support\Ui;
    $classeFiltre = $toutesClasses->firstWhere('id', (int) $classeId);
    $actifs = [
        'search' => $search ? 'Recherche : « ' . $search . ' »' : null,
        'classe_id' => $classeFiltre ? 'Classe : ' . $classeFiltre->nom : null,
    ];
    $coef = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
@endphp

@section('title', 'Matières par classe')
@section('sous-titre', 'Les matières de chaque classe et leur coefficient, utilisés pour les moyennes des bulletins.')
@section('actions')
    <x-ui.bouton icone="plus" :href="route('admin.classe_matieres.manage')">Gérer une classe</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Classes" :valeur="$stats['total_classes']" />
    <x-ui.stat libelle="Classes avec matières" :valeur="$stats['classes_avec_matieres']" :ton="$stats['classes_avec_matieres'] < $stats['total_classes'] ? 'attention' : 'bon'" :aide="$stats['total_classes'] - $stats['classes_avec_matieres'] . ' sans matière'" />
    <x-ui.stat libelle="Matières rattachées" :valeur="$stats['total_assignations']" />
    <x-ui.stat libelle="Coefficient moyen" :valeur="$coef($stats['moyenne_coefficient'])" />
</div>

<x-ui.tableau :liste="$classes" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Nom de la classe…" />
        <x-ui.filtres :actifs="$classeFiltre ? 1 : 0">
            <x-ui.champ label="Classe" nom="classe_id">
                <select id="classe_id" name="classe_id" class="{{ Ui::CHAMP }}">
                    <option value="">Toutes</option>
                    @foreach($toutesClasses as $c)<option value="{{ $c->id }}" @selected($classeId == $c->id)>{{ $c->nom }}</option>@endforeach
                </select>
            </x-ui.champ>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Classe</th>
        <th class="{{ Ui::TH }}">Matières (coefficient)</th>
        <th class="{{ Ui::TH }} hidden md:table-cell text-right">Total coef.</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($classes as $classe)
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }} whitespace-nowrap"><p class="font-medium text-gray-900 dark:text-white">{{ $classe->nom }}</p><p class="text-xs text-gray-500">{{ $classe->matieres->count() }} matière(s)</p></td>
            <td class="{{ Ui::TD }}">
                <div class="flex flex-wrap gap-1.5">
                    @forelse($classe->matieres->sortBy(fn ($cm) => $cm->matiere?->nom) as $cm)
                        <x-ui.badge>{{ $cm->matiere?->nom }} <span class="ml-1 text-gray-400">×{{ $coef($cm->coefficient) }}</span></x-ui.badge>
                    @empty
                        <span class="text-sm text-amber-700 dark:text-amber-400">Aucune matière : les bulletins ne pourront pas être calculés.</span>
                    @endforelse
                </div>
            </td>
            <td class="{{ Ui::TD }} hidden text-right tabular-nums md:table-cell">{{ $coef($classe->matieres->sum('coefficient')) }}</td>
            <td class="{{ Ui::TD }} text-right"><x-ui.bouton genre="secondaire" taille="petit" :href="route('admin.classe_matieres.manage', ['classe_id' => $classe->id])">Gérer</x-ui.bouton></td>
        </tr>
    @endforeach

    <x-slot:vide><x-ui.vide titre="Aucune classe ne correspond" texte="Retirez un filtre, ou créez d'abord les classes." /></x-slot:vide>
</x-ui.tableau>
@endsection
