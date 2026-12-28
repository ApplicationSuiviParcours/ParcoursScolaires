@extends('layouts.app')

@php
    use App\Support\Ui;
    $b = $bulletin;
    $ecole = \App\Models\Etablissement::courant();
    $max = $ecole->note_max ?: 20;
    $nombre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $echelle = fn ($sur20) => $nombre($sur20 * $max / 20);
@endphp

@section('title', 'Bulletin de ' . ($b->eleve ? $b->eleve->prenom . ' ' . $b->eleve->nom : 'l\'élève'))
@section('sous-titre', collect([$b->classe?->nom, $b->periode, $b->anneeScolaire?->nom])->filter()->implode(' · '))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.bulletins.index', ['classe_id' => $b->classe_id, 'periode' => $b->periode, 'annee_scolaire_id' => $b->annee_scolaire_id])">Bulletins de la classe</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.bulletins.print', $b)" target="_blank">Imprimer</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.bulletins.edit', $b)">Modifier</x-ui.bouton>
    <form method="POST" action="{{ route('admin.bulletins.publication', $b) }}">
        @csrf @method('PATCH')
        <x-ui.bouton type="submit" :genre="$b->isPublished() ? 'secondaire' : 'principal'">{{ $b->isPublished() ? 'Repasser en brouillon' : 'Publier' }}</x-ui.bouton>
    </form>
@endsection

@section('content')
@unless($b->isPublished())
    <x-ui.alerte type="info" class="mb-6">Ce bulletin est un brouillon : l'élève et ses parents ne le voient pas encore.</x-ui.alerte>
@endunless

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Moyenne générale" :valeur="$echelle($stats['moyenne']) . ' / ' . $max" />
    <x-ui.stat libelle="Rang" :valeur="$stats['rang'] ? $stats['rang'] . ($stats['effectif'] ? ' / ' . $stats['effectif'] : '') : '—'" />
    <x-ui.stat libelle="Mention" :valeur="$stats['mention'] ?: '—'" />
    <x-ui.stat libelle="Notes prises en compte" :valeur="$stats['total_notes']" />
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <x-ui.tableau>
            <x-slot:outils><h2 class="text-base font-semibold text-gray-900 dark:text-white">Résultats par matière</h2><span class="text-sm text-gray-500">{{ count($notesParMatiere) }} matière(s)</span></x-slot:outils>
            <x-slot:tete>
                <th class="{{ Ui::TH }}">Matière</th>
                <th class="{{ Ui::TH }} text-right">Coef.</th>
                <th class="{{ Ui::TH }} text-right">Moyenne</th>
                <th class="{{ Ui::TH }} hidden text-right sm:table-cell">Points</th>
                <th class="{{ Ui::TH }} hidden md:table-cell">Notes</th>
            </x-slot:tete>
            @forelse($notesParMatiere as $m)
                <tr>
                    <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ $m['matiere_nom'] }}</td>
                    <td class="{{ Ui::TD }} text-right tabular-nums">{{ $nombre($m['coefficient']) }}</td>
                    <td class="{{ Ui::TD }} whitespace-nowrap text-right font-medium tabular-nums {{ $m['moyenne'] < $ecole->seuil_sur20 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">{{ $echelle($m['moyenne']) }}</td>
                    <td class="{{ Ui::TD }} hidden text-right tabular-nums sm:table-cell">{{ $nombre($m['moyenne'] * $max / 20 * $m['coefficient']) }}</td>
                    <td class="{{ Ui::TD }} hidden md:table-cell">
                        <div class="flex flex-wrap gap-1">
                            @foreach($m['notes'] as $n)<span class="rounded bg-gray-100 px-1.5 py-0.5 text-xs tabular-nums text-gray-700 dark:bg-white/10 dark:text-gray-300" title="{{ $n['evaluation'] }}">{{ $echelle($n['note']) }}</span>@endforeach
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.vide titre="Aucune note sur la période" texte="Le bulletin a été généré sans note : vérifiez que les évaluations de la période sont notées, puis générez-le de nouveau." /></td></tr>
            @endforelse
        </x-ui.tableau>
        <p class="mt-2 text-xs text-gray-500">Moyennes et notes sur {{ $max }}.</p>
    </div>

    <div class="space-y-6">
        <x-ui.carte titre="Appréciation">
            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $b->appreciation_generale ?: 'Aucune appréciation.' }}</p>
            <a href="{{ route('admin.bulletins.edit', $b) }}" class="mt-3 inline-block text-sm font-medium text-primary-700 hover:underline dark:text-primary-300">Modifier l'appréciation</a>
        </x-ui.carte>
        <x-ui.carte titre="Élève">
            @if($b->eleve)
                <dl class="space-y-4">
                    <x-ui.info libelle="Nom"><a href="{{ route('admin.eleves.show', $b->eleve) }}" class="text-primary-700 hover:underline dark:text-primary-300">{{ $b->eleve->prenom }} {{ $b->eleve->nom }}</a></x-ui.info>
                    <x-ui.info libelle="Matricule" :valeur="$b->eleve->matricule" />
                    <x-ui.info libelle="Date du bulletin" :valeur="$b->date_bulletin ? \Illuminate\Support\Carbon::parse($b->date_bulletin)->format('d/m/Y') : null" />
                </dl>
            @endif
        </x-ui.carte>
        @unless($b->isPublished())
            <form method="POST" action="{{ route('admin.bulletins.destroy', $b) }}" onsubmit="return confirm('Supprimer ce bulletin ? Il pourra être généré de nouveau.')">
                @csrf @method('DELETE')
                <x-ui.bouton genre="danger" taille="petit" type="submit">Supprimer le bulletin</x-ui.bouton>
            </form>
        @endunless
    </div>
</div>
@endsection
