@extends('layouts.app')

@php
    use App\Support\Ui;
    use App\Models\EmploiDuTemps;
    $classe = $classes->firstWhere('id', $classeId);
    $enseignant = $enseignants->firstWhere('id', $enseignantId);
    $annee = $anneeScolaires->firstWhere('id', $anneeScolaireId);
    $actifs = [
        'classe_id' => $classe ? 'Classe : ' . $classe->nom : null,
        'enseignant_id' => $enseignant ? 'Enseignant : ' . $enseignant->prenom . ' ' . $enseignant->nom : null,
        'jour' => $jour ? 'Jour : ' . (EmploiDuTemps::JOURS[$jour] ?? $jour) : null,
        'annee_scolaire_id' => request('annee_scolaire_id') && $annee ? 'Année : ' . $annee->nom : null,
    ];
    $parametres = array_filter(['classe_id' => $classeId, 'enseignant_id' => $enseignantId, 'annee_scolaire_id' => $anneeScolaireId]);
    $heure = fn ($h) => mb_substr($h ?? '', 0, 5);
@endphp

@section('title', 'Emploi du temps')
@section('sous-titre', ($annee ? 'Année ' . $annee->nom . '. ' : '') . 'Choisissez une classe ou un enseignant pour voir sa semaine.')
@section('actions')
    @if($semaine)
        <x-ui.bouton genre="secondaire" :href="route('admin.emploi_du_temps.imprimer', $parametres)" target="_blank">Imprimer</x-ui.bouton>
        <x-ui.bouton genre="secondaire" :href="route('admin.emploi_du_temps.exportPdf', $parametres)">PDF</x-ui.bouton>
    @endif
    <x-ui.bouton icone="plus" :href="route('admin.emploi_du_temps.create', array_filter(['classe_id' => $classeId, 'enseignant_id' => $enseignantId]))">Ajouter un cours</x-ui.bouton>
@endsection

@section('content')
<form method="GET" class="{{ Ui::CARTE }} mb-6 grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
    <x-ui.champ label="Classe" nom="classe_id">
        <select id="classe_id" name="classe_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()"><option value="">Toutes</option>
            @foreach($classes as $c)<option value="{{ $c->id }}" @selected($classeId == $c->id)>{{ $c->nom }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Enseignant" nom="enseignant_id">
        <select id="enseignant_id" name="enseignant_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()"><option value="">Tous</option>
            @foreach($enseignants as $e)<option value="{{ $e->id }}" @selected($enseignantId == $e->id)>{{ $e->nom }} {{ $e->prenom }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Jour" nom="jour">
        <select id="jour" name="jour" class="{{ Ui::CHAMP }}" onchange="this.form.submit()"><option value="">Tous</option>
            @foreach(EmploiDuTemps::JOURS as $n => $j)<option value="{{ $n }}" @selected($jour == $n)>{{ $j }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
        <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()">
            @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected($anneeScolaireId == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
        </select>
    </x-ui.champ>
    <noscript><x-ui.bouton type="submit">Afficher</x-ui.bouton></noscript>
</form>

@if($semaine)
    <h2 class="mb-3 text-base font-semibold text-gray-900 dark:text-white">Semaine {{ $classe ? 'de ' . $classe->nom : '' }}{{ $classe && $enseignant ? ' avec ' : '' }}{{ $enseignant ? ($classe ? '' : 'de ') . $enseignant->prenom . ' ' . $enseignant->nom : '' }}</h2>
    @if($semaine->isEmpty())
        <x-ui.carte class="mb-6"><x-ui.vide titre="Aucun cours cette année" texte="Ajoutez les cours un par un ; les conflits d'horaire sont vérifiés.">
            <x-ui.bouton icone="plus" :href="route('admin.emploi_du_temps.create', array_filter(['classe_id' => $classeId, 'enseignant_id' => $enseignantId]))">Ajouter un cours</x-ui.bouton>
        </x-ui.vide></x-ui.carte>
    @else
        <x-ui.semaine :emplois="$semaine" :detail="$classe ? 'enseignant' : 'classe'" modifier class="mb-8" />
    @endif
@endif

@unless($semaine && $semaine->isEmpty())
<x-ui.tableau :liste="$emplois" :actifs="$actifs">
    <x-slot:tete>
        <th class="{{ Ui::TH }}">Jour</th>
        <th class="{{ Ui::TH }}">Horaire</th>
        <th class="{{ Ui::TH }}">Classe</th>
        <th class="{{ Ui::TH }}">Matière</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Enseignant</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell">Salle</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($emplois as $e)
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ EmploiDuTemps::JOURS[(int) $e->jour] ?? $e->jour }}</td>
            <td class="{{ Ui::TD }} whitespace-nowrap tabular-nums">{{ $heure($e->heure_debut) }} – {{ $heure($e->heure_fin) }}</td>
            <td class="{{ Ui::TD }}"><a href="{{ request()->fullUrlWithQuery(['classe_id' => $e->classe_id, 'page' => null]) }}" class="hover:text-primary-700 dark:hover:text-primary-300">{{ $e->classe?->nom ?? '—' }}</a></td>
            <td class="{{ Ui::TD }}">{{ $e->matiere?->nom ?? '—' }}</td>
            <td class="{{ Ui::TD }} hidden md:table-cell">@if($e->enseignant)<a href="{{ request()->fullUrlWithQuery(['enseignant_id' => $e->enseignant_id, 'page' => null]) }}" class="hover:text-primary-700 dark:hover:text-primary-300">{{ $e->enseignant->prenom }} {{ $e->enseignant->nom }}</a>@else — @endif</td>
            <td class="{{ Ui::TD }} hidden lg:table-cell">{{ $e->salle ?: '—' }}</td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('admin.emploi_du_temps.edit', $e)" icone="modifier" titre="Modifier" />
                <form method="POST" action="{{ route('admin.emploi_du_temps.destroy', $e) }}" class="inline" onsubmit="return confirm('Retirer ce cours de l\'emploi du temps ?')">
                    @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Retirer" danger />
                </form>
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucun cours ne correspond' : 'Aucun cours cette année'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'Ajoutez les cours de chaque classe ; les conflits d\'horaire sont vérifiés.'">
            @unless(array_filter($actifs))<x-ui.bouton icone="plus" :href="route('admin.emploi_du_temps.create')">Ajouter un cours</x-ui.bouton>@endunless
        </x-ui.vide>
    </x-slot:vide>
</x-ui.tableau>
@endunless
@endsection
