@extends('layouts.app')

@php
    use App\Support\Ui;
    $nomDe = fn ($liste, $id) => optional($liste->firstWhere('id', $id))->nom;
    $actifs = [
        'search' => $search ? 'Recherche : « ' . $search . ' »' : null,
        'quand' => ['a_venir' => 'À venir', 'passees' => 'Passées'][$quand] ?? null,
        'classe_id' => $classe_id ? 'Classe : ' . $nomDe($classes, $classe_id) : null,
        'matiere_id' => $matiere_id ? 'Matière : ' . $nomDe($matieres, $matiere_id) : null,
        'type' => $type ? 'Type : ' . ($types[$type] ?? $type) : null,
        'periode' => $periode ? 'Période : ' . $periode : null,
        'annee_scolaire_id' => request('annee_scolaire_id') ? 'Année : ' . $nomDe($anneeScolaires, request('annee_scolaire_id')) : null,
    ];
@endphp

@section('title', 'Évaluations')
@section('sous-titre', 'Devoirs, contrôles et examens de toutes les classes.')
@section('actions')
    <x-ui.bouton icone="plus" :href="route('admin.evaluations.create')">Nouvelle évaluation</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Évaluations" :valeur="$totalEvaluations" />
    <a href="{{ request()->fullUrlWithQuery(['quand' => 'a_venir', 'page' => null]) }}" class="block rounded-xl"><x-ui.stat libelle="À venir" :valeur="$upcomingCount" /></a>
    <a href="{{ request()->fullUrlWithQuery(['quand' => 'passees', 'page' => null]) }}" class="block rounded-xl"><x-ui.stat libelle="Passées" :valeur="$pastCount" /></a>
    <x-ui.stat libelle="Passées sans aucune note" :valeur="$sansNote" :aide="$sansNote ? 'à rappeler aux enseignants' : null" />
</div>

<x-ui.tableau :liste="$evaluations" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Nom ou description…" />
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['search' => 1])))">
            <x-ui.champ label="Quand" nom="quand">
                <select id="quand" name="quand" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                    <option value="a_venir" @selected($quand === 'a_venir')>À venir</option><option value="passees" @selected($quand === 'passees')>Passées</option>
                </select>
            </x-ui.champ>
            <x-ui.champ label="Classe" nom="classe_id">
                <select id="classe_id" name="classe_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                    @foreach($classes as $c)<option value="{{ $c->id }}" @selected($classe_id == $c->id)>{{ $c->nom }}</option>@endforeach
                </select>
            </x-ui.champ>
            <x-ui.champ label="Matière" nom="matiere_id">
                <select id="matiere_id" name="matiere_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                    @foreach($matieres as $m)<option value="{{ $m->id }}" @selected($matiere_id == $m->id)>{{ $m->nom }}</option>@endforeach
                </select>
            </x-ui.champ>
            <div class="grid grid-cols-2 gap-3">
                <x-ui.champ label="Type" nom="type">
                    <select id="type" name="type" class="{{ Ui::CHAMP }}"><option value="">Tous</option>
                        @foreach($types as $code => $libelle)<option value="{{ $code }}" @selected($type === $code)>{{ $libelle }}</option>@endforeach
                    </select>
                </x-ui.champ>
                <x-ui.champ label="Période" nom="periode">
                    <select id="periode" name="periode" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                        @foreach($periodes as $p)<option @selected($periode === $p)>{{ $p }}</option>@endforeach
                    </select>
                </x-ui.champ>
            </div>
            <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
                <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                    @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected(request('annee_scolaire_id') == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
                </select>
            </x-ui.champ>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Évaluation</th>
        <th class="{{ Ui::TH }}">Classe</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Date</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell">Enseignant</th>
        <th class="{{ Ui::TH }} text-right">Notes</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($evaluations as $ev)
        @php $passee = $ev->date_evaluation?->lt(today()); @endphp
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                <a href="{{ route('admin.evaluations.show', $ev) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $ev->nom }}</a>
                <p class="text-xs text-gray-500">{{ $ev->matiere?->nom }} · {{ $types[$ev->type] ?? ucfirst($ev->type) }} · {{ $ev->periode }}</p>
            </td>
            <td class="{{ Ui::TD }}">{{ $ev->classe?->nom ?? '—' }}</td>
            <td class="{{ Ui::TD }} hidden whitespace-nowrap md:table-cell">
                {{ $ev->date_evaluation?->format('d/m/Y') }}
                @unless($passee)<x-ui.badge couleur="primaire">à venir</x-ui.badge>@endunless
            </td>
            <td class="{{ Ui::TD }} hidden lg:table-cell">{{ $ev->enseignant ? $ev->enseignant->prenom . ' ' . $ev->enseignant->nom : '—' }}</td>
            <td class="{{ Ui::TD }} text-right tabular-nums">
                @if($ev->notes_count)<span class="font-medium">{{ $ev->notes_count }}</span>
                @elseif($passee)<x-ui.badge couleur="orange">aucune</x-ui.badge>
                @else<span class="text-gray-400">—</span>@endif
            </td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('admin.evaluations.show', $ev)" icone="voir" titre="Voir" />
                <x-ui.action :href="route('admin.evaluations.edit', $ev)" icone="modifier" titre="Modifier" />
                <x-ui.action :href="route('admin.evaluations.duplicate', $ev)" icone="dupliquer" titre="Dupliquer" onclick="return confirm('Créer une copie de cette évaluation, datée dans 7 jours ?')" />
                @unless($ev->notes_count)
                    <form method="POST" action="{{ route('admin.evaluations.destroy', $ev) }}" class="inline" onsubmit="return confirm('Supprimer l\'évaluation {{ e(addslashes($ev->nom)) }} ?')">
                        @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                    </form>
                @endunless
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucune évaluation ne correspond' : 'Aucune évaluation'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'Les enseignants créent leurs évaluations ; vous pouvez aussi en créer ici.'">
            @unless(array_filter($actifs))<x-ui.bouton icone="plus" :href="route('admin.evaluations.create')">Nouvelle évaluation</x-ui.bouton>@endunless
        </x-ui.vide>
    </x-slot:vide>
</x-ui.tableau>
@endsection
