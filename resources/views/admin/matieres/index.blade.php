@extends('layouts.app')

@php
    use App\Support\Ui;
    $actifs = [
        'search' => request('search') ? 'Recherche : « ' . request('search') . ' »' : null,
        'coefficient_min' => request('coefficient_min') ? 'Coef. ≥ ' . request('coefficient_min') : null,
        'coefficient_max' => request('coefficient_max') ? 'Coef. ≤ ' . request('coefficient_max') : null,
    ];
    $tri = fn (string $colonne, string $libelle) => '<a href="' . e(request()->fullUrlWithQuery(['order_by' => $colonne, 'order_dir' => request('order_by', 'nom') === $colonne && request('order_dir') !== 'desc' ? 'desc' : 'asc', 'page' => null])) . '" class="inline-flex items-center gap-1 hover:text-gray-900 dark:hover:text-white">' . e($libelle)
        . (request('order_by', 'nom') === $colonne ? '<span aria-hidden="true">' . (request('order_dir') === 'desc' ? '↓' : '↑') . '</span>' : '') . '</a>';
@endphp

@section('title', 'Matières')
@section('sous-titre', 'Les matières enseignées et leur coefficient par défaut.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.matieres.export', request()->query())">Exporter</x-ui.bouton>
    <x-ui.bouton icone="plus" :href="route('admin.matieres.create')">Nouvelle matière</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Matières" :valeur="$stats['total']" />
    <x-ui.stat libelle="Coefficient moyen" :valeur="str_replace('.', ',', $stats['coefficient_moyen'])" :aide="'de ' . $stats['coefficient_min'] . ' à ' . $stats['coefficient_max']" />
    <x-ui.stat libelle="Avec des évaluations" :valeur="$stats['avec_evaluations']" />
    <x-ui.stat libelle="Avec des absences" :valeur="$stats['avec_absences']" />
</div>

<x-ui.tableau :liste="$matieres" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Nom, code, description…" />
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['search' => 1])))">
            <div class="grid grid-cols-2 gap-3">
                <x-ui.champ label="Coefficient min." nom="coefficient_min"><input id="coefficient_min" type="number" min="1" max="10" name="coefficient_min" value="{{ request('coefficient_min') }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
                <x-ui.champ label="Coefficient max." nom="coefficient_max"><input id="coefficient_max" type="number" min="1" max="10" name="coefficient_max" value="{{ request('coefficient_max') }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
            </div>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">{!! $tri('nom', 'Matière') !!}</th>
        <th class="{{ Ui::TH }} hidden sm:table-cell">{!! $tri('code', 'Code') !!}</th>
        <th class="{{ Ui::TH }} text-right">{!! $tri('coefficient', 'Coef.') !!}</th>
        <th class="{{ Ui::TH }} hidden md:table-cell text-right">Classes</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell text-right">Évaluations</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($matieres as $matiere)
        @php $utilisee = $matiere->evaluations_count || $matiere->absences_count || $matiere->classe_matieres_count; @endphp
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                <a href="{{ route('admin.matieres.show', $matiere) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $matiere->nom }}</a>
                @if($matiere->description)<p class="max-w-md truncate text-xs text-gray-500" title="{{ $matiere->description }}">{{ $matiere->description }}</p>@endif
            </td>
            <td class="{{ Ui::TD }} hidden sm:table-cell"><x-ui.badge>{{ $matiere->code }}</x-ui.badge></td>
            <td class="{{ Ui::TD }} text-right font-medium tabular-nums">{{ $matiere->coefficient }}</td>
            <td class="{{ Ui::TD }} hidden text-right tabular-nums md:table-cell">{{ $matiere->classe_matieres_count }}</td>
            <td class="{{ Ui::TD }} hidden text-right tabular-nums lg:table-cell">{{ $matiere->evaluations_count }}</td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('admin.matieres.show', $matiere)" icone="voir" titre="Voir" />
                <x-ui.action :href="route('admin.matieres.duplicate', $matiere)" icone="dupliquer" titre="Dupliquer" onclick="return confirm('Créer une copie de {{ e(addslashes($matiere->nom)) }} ?')" />
                <x-ui.action :href="route('admin.matieres.edit', $matiere)" icone="modifier" titre="Modifier" />
                @unless($utilisee)
                    <form method="POST" action="{{ route('admin.matieres.destroy', $matiere) }}" class="inline" onsubmit="return confirm('Supprimer la matière {{ e(addslashes($matiere->nom)) }} ?')">
                        @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                    </form>
                @endunless
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucune matière ne correspond' : 'Aucune matière'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'Ajoutez les matières enseignées dans l\'établissement.'">
            @unless(array_filter($actifs))<x-ui.bouton icone="plus" :href="route('admin.matieres.create')">Nouvelle matière</x-ui.bouton>@endunless
        </x-ui.vide>
    </x-slot:vide>
</x-ui.tableau>
@endsection
