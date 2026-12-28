@extends('layouts.app')

@section('title', 'Absences')
@section('sous-titre', 'Les absences des élèves de vos classes.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('enseignant.absences.calendrier')">Calendrier</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('enseignant.absences.statistiques')">Bilan</x-ui.bouton>
    <x-ui.bouton :href="route('enseignant.appel.create')">Faire l'appel</x-ui.bouton>
@endsection

@php
    use App\Support\Ui;
    $filtre = ! empty($filtres);
    $heure = fn ($h) => $h ? \Illuminate\Support\Carbon::parse($h)->format('H\hi') : '';
@endphp

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Absences" :valeur="$statistiques['total_absences']" aide="depuis le début" />
    <x-ui.stat libelle="Ce mois-ci" :valeur="$statistiques['ce_mois']" :aide="now()->translatedFormat('F Y')" />
    <x-ui.stat libelle="Non justifiées" :valeur="$statistiques['non_justifiees']" :lien="route('enseignant.absences.index', ['statut' => 'non_justifie'])" :aide="$statistiques['non_justifiees'] ? 'à suivre avec les familles' : 'aucune'" :ton="$statistiques['non_justifiees'] ? 'attention' : 'bon'" />
    <x-ui.stat libelle="Justifiées" :valeur="$statistiques['taux_justification'] . ' %'" :aide="$statistiques['justifiees'] . ' absence(s)'" />
</div>

<x-ui.carte titre="Liste des absences" serre>
    <form method="GET" class="grid grid-cols-1 gap-3 border-b border-gray-100 p-5 dark:border-white/10 sm:grid-cols-2 lg:grid-cols-4">
        <label class="sr-only" for="eleve">Élève</label>
        <input id="eleve" name="eleve" value="{{ $filtres['eleve'] ?? '' }}" placeholder="Nom ou matricule de l'élève…" class="{{ Ui::CHAMP }}">
        <select name="classe_id" aria-label="Classe" class="{{ Ui::CHAMP }}" onchange="this.form.submit()">
            <option value="">Toutes les classes</option>
            @foreach($classes as $c)<option value="{{ $c->id }}" @selected(($filtres['classe_id'] ?? '') == $c->id)>{{ $c->nom }}</option>@endforeach
        </select>
        <select name="matiere_id" aria-label="Matière" class="{{ Ui::CHAMP }}" onchange="this.form.submit()">
            <option value="">Toutes les matières</option>
            @foreach($matieres as $m)<option value="{{ $m->id }}" @selected(($filtres['matiere_id'] ?? '') == $m->id)>{{ $m->nom }}</option>@endforeach
        </select>
        <select name="statut" aria-label="Justification" class="{{ Ui::CHAMP }}" onchange="this.form.submit()">
            <option value="">Justifiées ou non</option>
            <option value="non_justifie" @selected(($filtres['statut'] ?? '') === 'non_justifie')>Non justifiées</option>
            <option value="justifie" @selected(($filtres['statut'] ?? '') === 'justifie')>Justifiées</option>
        </select>
        <div class="flex items-center gap-2 sm:col-span-2">
            <label for="date_debut" class="text-sm text-gray-500">Du</label>
            <input id="date_debut" type="date" name="date_debut" value="{{ $filtres['date_debut'] ?? '' }}" class="{{ Ui::CHAMP }}">
            <label for="date_fin" class="text-sm text-gray-500">au</label>
            <input id="date_fin" type="date" name="date_fin" value="{{ $filtres['date_fin'] ?? '' }}" class="{{ Ui::CHAMP }}">
        </div>
        <div class="flex gap-2 sm:col-span-2 lg:justify-end">
            <x-ui.bouton genre="secondaire" type="submit">Rechercher</x-ui.bouton>
            @if($filtre)<x-ui.bouton genre="discret" :href="route('enseignant.absences.index')">Effacer</x-ui.bouton>@endif
        </div>
    </form>

    @if($absences->isEmpty())
        <x-ui.vide :titre="$filtre ? 'Aucune absence ne correspond' : 'Aucune absence'" :texte="$filtre ? 'Modifiez ou effacez les filtres.' : 'Les absences notées pendant l\'appel apparaîtront ici.'" />
    @else
        <div class="overflow-x-auto">
            <table class="{{ Ui::TABLEAU }}">
                <thead class="{{ Ui::TETE }}"><tr>
                    <th class="{{ Ui::TH }}">Élève</th>
                    <th class="{{ Ui::TH }}">Date</th>
                    <th class="{{ Ui::TH }} hidden md:table-cell">Matière</th>
                    <th class="{{ Ui::TH }}">Statut</th>
                    <th class="{{ Ui::TH }} hidden lg:table-cell">Motif</th>
                    <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
                </tr></thead>
                <tbody class="{{ Ui::LIGNES }}">
                    @foreach($absences as $absence)
                        <tr>
                            <td class="{{ Ui::TD }}">
                                <p class="font-medium text-gray-900 dark:text-white">{{ $absence->eleve?->nom }} {{ $absence->eleve?->prenom }}</p>
                                <p class="text-xs text-gray-500">{{ $classesEleves[$absence->eleve_id] ?? '' }}</p>
                            </td>
                            <td class="{{ Ui::TD }} whitespace-nowrap">
                                <p class="text-gray-900 dark:text-gray-100">{{ $absence->date_absence?->translatedFormat('D d M Y') }}</p>
                                <p class="text-xs text-gray-500">{{ $heure($absence->heure_debut) }}@if($absence->heure_fin) – {{ $heure($absence->heure_fin) }}@endif</p>
                            </td>
                            <td class="{{ Ui::TD }} hidden md:table-cell">{{ $absence->matiere?->nom ?? '—' }}</td>
                            <td class="{{ Ui::TD }}">
                                @if($absence->justifiee)<x-ui.badge couleur="vert">Justifiée</x-ui.badge>@else<x-ui.badge couleur="orange">Non justifiée</x-ui.badge>@endif
                            </td>
                            <td class="{{ Ui::TD }} hidden max-w-xs truncate text-gray-500 lg:table-cell" title="{{ $absence->motif }}">{{ $absence->motif ?: '—' }}</td>
                            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                                @unless($absence->justifiee)
                                    <x-ui.action :href="route('enseignant.absences.edit', $absence->id) . '#justification'" icone="justifier" titre="Justifier" />
                                @endunless
                                @if($matieres->contains('id', $absence->matiere_id))
                                    <x-ui.action :href="route('enseignant.absences.edit', $absence->id)" icone="modifier" titre="Modifier" />
                                    <form method="POST" action="{{ route('enseignant.absences.destroy', $absence->id) }}" class="inline" onsubmit="return confirm('Supprimer cette absence ? L\'élève sera compté présent.')">
                                        @csrf @method('DELETE')
                                        <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                                    </form>
                                @elseif($absence->justifiee)
                                    <x-ui.action :href="route('enseignant.absences.edit', $absence->id)" icone="voir" titre="Voir" />
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-pagination :liste="$absences" />
    @endif
</x-ui.carte>
@endsection
