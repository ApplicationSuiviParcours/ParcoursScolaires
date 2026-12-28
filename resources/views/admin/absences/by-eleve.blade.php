@extends('layouts.app')

@php
    use App\Support\Ui;
    $heure = fn ($h) => $h ? \Illuminate\Support\Carbon::parse($h)->format('H:i') : null;
@endphp

@section('title', 'Absences de ' . $eleve->prenom . ' ' . $eleve->nom)
@section('sous-titre', 'Matricule ' . $eleve->matricule)
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.eleves.show', $eleve)">Fiche de l'élève</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.eleves.calendrier-absences', $eleve)">Calendrier</x-ui.bouton>
    <x-ui.bouton icone="plus" :href="route('admin.absences.create', ['eleve_id' => $eleve->id])">Ajouter une absence</x-ui.bouton>
@endsection

@section('content')
<form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
    <x-ui.champ label="Année scolaire" nom="annee_scolaire_id" class="w-full sm:w-64">
        <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()"><option value="">Toutes</option>
            @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected($anneeScolaireId == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
        </select>
    </x-ui.champ>
    <noscript><x-ui.bouton type="submit">Afficher</x-ui.bouton></noscript>
</form>

<div class="mb-6 grid grid-cols-3 gap-4">
    <x-ui.stat libelle="Absences" :valeur="$stats['total']" />
    <x-ui.stat libelle="Justifiées" :valeur="$stats['justifiees']" />
    <x-ui.stat libelle="Non justifiées" :valeur="$stats['non_justifiees']" />
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <x-ui.tableau>
            <x-slot:tete>
                <th class="{{ Ui::TH }}">Date</th>
                <th class="{{ Ui::TH }}">Matière</th>
                <th class="{{ Ui::TH }} hidden md:table-cell">Motif</th>
                <th class="{{ Ui::TH }}">Statut</th>
                <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
            </x-slot:tete>
            @forelse($absences as $absence)
                <tr>
                    <td class="{{ Ui::TD }} whitespace-nowrap">
                        {{ $absence->date_absence?->format('d/m/Y') }}
                        @if($heure($absence->heure_debut))<p class="text-xs text-gray-500">{{ $heure($absence->heure_debut) }}{{ $heure($absence->heure_fin) ? ' – ' . $heure($absence->heure_fin) : '' }}</p>@endif
                    </td>
                    <td class="{{ Ui::TD }}">{{ $absence->matiere?->nom ?? 'Matière non précisée' }}</td>
                    <td class="{{ Ui::TD }} hidden max-w-xs truncate md:table-cell" title="{{ $absence->motif }}">{{ $absence->motif ?: '—' }}</td>
                    <td class="{{ Ui::TD }}">@if($absence->justifiee)<x-ui.badge couleur="vert">Justifiée</x-ui.badge>@else<x-ui.badge couleur="orange">Non justifiée</x-ui.badge>@endif</td>
                    <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                        @unless($absence->justifiee)<x-ui.action :href="route('admin.absences.edit', $absence) . '#justification'" icone="justifier" titre="Justifier" />@endunless
                        <x-ui.action :href="route('admin.absences.edit', $absence)" icone="modifier" titre="Modifier" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.vide titre="Aucune absence" :texte="$anneeScolaireId ? 'Aucune absence cette année.' : 'Cet élève n\'a jamais été absent.'" /></td></tr>
            @endforelse
        </x-ui.tableau>
    </div>

    <x-ui.carte titre="Par matière">
        @forelse($stats['par_matiere']->sortByDesc('total') as $m)
            <div class="flex items-center justify-between border-b border-gray-100 py-2 text-sm last:border-0 dark:border-white/5">
                <span class="text-gray-700 dark:text-gray-300">{{ $m['matiere']?->nom ?? 'Matière non précisée' }}</span>
                <span class="tabular-nums"><span class="font-medium text-gray-900 dark:text-white">{{ $m['total'] }}</span> <span class="text-xs text-gray-500">dont {{ $m['justifiees'] }} justifiée(s)</span></span>
            </div>
        @empty
            <p class="text-sm text-gray-500">Rien à signaler.</p>
        @endforelse
    </x-ui.carte>
</div>
@endsection
