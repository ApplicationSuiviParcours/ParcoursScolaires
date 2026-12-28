@extends('layouts.app')

@php
    use App\Support\Ui;
    $ev = $evaluation;
    $s = $statistiques;
    $nombre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $ecole = \App\Models\Etablissement::courant();
    $max = $ecole->note_max ?: 20;
    // Les statistiques sont calculées sur 20 et affichées dans l'échelle de l'école
    $echelle = fn ($sur20) => $nombre($sur20 * $max / 20);
    $autreEchelle = (float) $ev->bareme !== (float) $max;
@endphp

@section('title', $ev->nom)
@section('sous-titre', collect([$ev->matiere?->nom, $ev->classe?->nom, $ev->date_evaluation?->translatedFormat('l j F Y')])->filter()->implode(' · '))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.evaluations.index')">Toutes les évaluations</x-ui.bouton>
    @if($s['notes_count'])<x-ui.bouton genre="secondaire" :href="route('admin.evaluations.export', $ev)">Exporter les notes</x-ui.bouton>@endif
    <x-ui.bouton :href="route('admin.evaluations.edit', $ev)">Modifier</x-ui.bouton>
@endsection

@section('content')
@if(! $ev->enseignant_id)
    <x-ui.alerte type="attention" class="mb-6">Aucun enseignant n'est rattaché à cette évaluation : affectez un enseignant à {{ $ev->matiere?->nom }} en {{ $ev->classe?->nom }}, puis enregistrez de nouveau l'évaluation.</x-ui.alerte>
@endif

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Notes saisies" :valeur="$s['notes_count'] . ($s['attendues'] ? ' / ' . $s['attendues'] : '')" :aide="$s['attendues'] && $s['notes_count'] < $s['attendues'] ? ($s['attendues'] - $s['notes_count']) . ' élève(s) sans note' : null" />
    <x-ui.stat libelle="Moyenne" :valeur="$s['notes_count'] ? $echelle($s['moyenne']) . ' / ' . $max : '—'" />
    <x-ui.stat libelle="Réussite" :valeur="$s['notes_count'] ? round($s['taux_reussite']) . ' %' : '—'" :aide="'notes ≥ ' . $nombre($ecole->seuil_passage) . ' / ' . $max" />
    <x-ui.stat libelle="Plus basse · plus haute" :valeur="$s['notes_count'] ? $echelle($s['notes_min']) . ' · ' . $echelle($s['notes_max']) : '—'" :aide="'sur ' . $max" />
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6">
        <x-ui.carte titre="Détails">
            <dl class="space-y-4">
                <x-ui.info libelle="Type" :valeur="\App\Models\Evaluation::getTypesForAdmin()[$ev->type] ?? ucfirst($ev->type)" />
                <x-ui.info libelle="Période" :valeur="$ev->periode . ($ev->anneeScolaire ? ' · ' . $ev->anneeScolaire->nom : '')" />
                <x-ui.info libelle="Barème · coefficient" :valeur="'sur ' . $nombre($ev->bareme) . ' · coef. ' . $nombre($ev->coefficient)" />
                <x-ui.info libelle="Enseignant" :valeur="$ev->enseignant ? $ev->enseignant->prenom . ' ' . $ev->enseignant->nom : null" />
                <x-ui.info libelle="Description" :valeur="$ev->description" />
            </dl>
        </x-ui.carte>
        <x-ui.carte>
            <div class="flex flex-wrap gap-2">
                <x-ui.bouton genre="secondaire" taille="petit" :href="route('admin.evaluations.duplicate', $ev)" onclick="return confirm('Créer une copie de cette évaluation, datée dans 7 jours ?')">Dupliquer</x-ui.bouton>
                @unless($s['notes_count'])
                    <form method="POST" action="{{ route('admin.evaluations.destroy', $ev) }}" onsubmit="return confirm('Supprimer cette évaluation ?')">
                        @csrf @method('DELETE') <x-ui.bouton genre="danger" taille="petit" type="submit">Supprimer</x-ui.bouton>
                    </form>
                @endunless
            </div>
            @if($s['notes_count'])<p class="mt-3 text-xs text-gray-500">Une évaluation notée ne peut pas être supprimée.</p>@endif
        </x-ui.carte>
    </div>

    <div class="lg:col-span-2">
        <x-ui.tableau>
            <x-slot:outils><h2 class="text-base font-semibold text-gray-900 dark:text-white">Notes</h2></x-slot:outils>
            <x-slot:tete>
                <th class="{{ Ui::TH }}">Élève</th>
                <th class="{{ Ui::TH }} text-right">Note</th>
                @if($autreEchelle)<th class="{{ Ui::TH }} hidden text-right sm:table-cell">Sur {{ $max }}</th>@endif
                <th class="{{ Ui::TH }} hidden md:table-cell">Observation</th>
                <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
            </x-slot:tete>
            @forelse($ev->notes->sortBy(fn ($n) => $n->eleve?->nom . ' ' . $n->eleve?->prenom) as $note)
                <tr>
                    <td class="{{ Ui::TD }}">@if($note->eleve)<a href="{{ route('admin.eleves.show', $note->eleve) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $note->eleve->nom }} {{ $note->eleve->prenom }}</a>@else — @endif</td>
                    <td class="{{ Ui::TD }} whitespace-nowrap text-right font-medium tabular-nums {{ $note->est_reussite ? '' : 'text-red-600 dark:text-red-400' }}">{{ $nombre($note->note) }} <span class="font-normal text-gray-400">/ {{ $nombre($ev->bareme) }}</span></td>
                    @if($autreEchelle)<td class="{{ Ui::TD }} hidden text-right tabular-nums sm:table-cell">{{ $echelle($note->note_sur_20) }}</td>@endif
                    <td class="{{ Ui::TD }} hidden max-w-xs truncate md:table-cell" title="{{ $note->observation }}">{{ $note->observation ?: '—' }}</td>
                    <td class="{{ Ui::TD }} text-right"><x-ui.action :href="route('admin.notes.edit', $note)" icone="modifier" titre="Modifier la note" /></td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.vide titre="Aucune note" :texte="$ev->date_evaluation?->isFuture() ? 'L\'évaluation n\'a pas encore eu lieu.' : 'L\'enseignant n\'a pas encore saisi les notes.'" /></td></tr>
            @endforelse
        </x-ui.tableau>
    </div>
</div>
@endsection
