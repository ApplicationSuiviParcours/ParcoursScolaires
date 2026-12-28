@extends('layouts.app')

@php
    use App\Support\Ui;
    use App\Models\Inscription;
    $max = (float) ($ecole->note_max ?: 20);
    $nombre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $note = fn ($sur20) => $nombre($sur20 * $max / 20) . ' / ' . $nombre($max);
    $decidees = $classe ? $lignes->filter(fn ($l) => filled($l['inscription']->decision))->count() : 0;
@endphp

@section('title', 'Décisions de fin d\'année')
@section('sous-titre', 'Le système propose « Admis » si la moyenne annuelle atteint ' . $note($ecole->seuil_sur20) . ', sinon « Redouble ». Vous validez ou corrigez ; la décision paraît dans le parcours, décide du certificat de réussite et guide la réinscription.')

@section('content')
<form method="GET" class="{{ Ui::CARTE }} mb-6 grid grid-cols-1 gap-4 p-4 sm:grid-cols-3">
    <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
        <select id="annee_scolaire_id" name="annee_scolaire_id" onchange="this.form.classe_id.value=''; this.form.submit()" class="{{ Ui::CHAMP }}">
            @foreach($annees as $a)<option value="{{ $a->id }}" @selected($annee?->id === $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Classe" nom="classe_id">
        <select id="classe_id" name="classe_id" onchange="this.form.submit()" class="{{ Ui::CHAMP }}">
            <option value="">Choisir…</option>
            @foreach($classes as $c)<option value="{{ $c->id }}" @selected($classe?->id === $c->id)>{{ $c->nom }}</option>@endforeach
        </select>
    </x-ui.champ>
    <noscript><x-ui.bouton type="submit">Afficher</x-ui.bouton></noscript>
</form>

@if(! $classe)
    <div class="{{ Ui::CARTE }}"><x-ui.vide titre="Choisissez une classe" texte="Ses élèves s'affichent avec leur moyenne annuelle et la décision proposée." /></div>
@else
    @if($lignes->isNotEmpty())
        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <x-ui.stat libelle="Élèves" :valeur="$lignes->count()" />
            <x-ui.stat libelle="Décisions validées" :valeur="$decidees . ' / ' . $lignes->count()" :ton="$decidees < $lignes->count() ? 'attention' : 'bon'" :aide="$decidees < $lignes->count() ? ($lignes->count() - $decidees) . ' à décider' : 'tout est décidé'" />
            <x-ui.stat libelle="Proposés admis" :valeur="$lignes->where('proposition', 'admis')->count()" />
            <x-ui.stat libelle="Sans bulletin" :valeur="$lignes->whereNull('moyenne')->count()" />
        </div>
    @endif

    <form method="POST" action="{{ route('admin.decisions.store') }}" x-data>
        @csrf
        <input type="hidden" name="classe_id" value="{{ $classe->id }}">
        <input type="hidden" name="annee_scolaire_id" value="{{ $annee->id }}">

        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ $classe->nom }} · {{ $annee->nom }}</h2>
                @if($lignes->isNotEmpty())
                    <x-ui.bouton genre="secondaire" taille="petit"
                                 @click="$root.querySelectorAll('select[data-proposition]').forEach(s => { if (!s.value && s.dataset.proposition) s.value = s.dataset.proposition })">
                        Remplir les cases vides avec les propositions
                    </x-ui.bouton>
                @endif
        </div>
        <x-ui.tableau>
            <x-slot:tete>
                <th class="{{ Ui::TH }}">Élève</th>
                <th class="{{ Ui::TH }}">Moyenne annuelle</th>
                <th class="{{ Ui::TH }} hidden md:table-cell">Proposition</th>
                <th class="{{ Ui::TH }}">Décision</th>
                <th class="{{ Ui::TH }} hidden lg:table-cell">Motif (facultatif)</th>
            </x-slot:tete>
            @foreach($lignes as $l)
                @php $i = $l['inscription']; @endphp
                <tr>
                    <td class="{{ Ui::TD }}">
                        <a href="{{ route('admin.eleves.parcours', $l['eleve']) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $l['eleve']->nom }} {{ $l['eleve']->prenom }}</a>
                        <span class="block text-xs text-gray-500">{{ $l['eleve']->matricule }}</span>
                    </td>
                    <td class="{{ Ui::TD }} whitespace-nowrap">
                        @if($l['moyenne'] !== null)
                            <span class="font-medium tabular-nums {{ $l['moyenne'] >= $ecole->seuil_sur20 ? 'text-gray-900 dark:text-white' : 'text-red-600 dark:text-red-400' }}">{{ $note($l['moyenne']) }}</span>
                            <span class="block text-xs text-gray-500">{{ $l['bulletins'] }} bulletin(s)</span>
                        @else
                            <span class="text-gray-400">Pas de bulletin</span>
                        @endif
                    </td>
                    <td class="{{ Ui::TD }} hidden md:table-cell">
                        @if($l['proposition'])<x-ui.badge :couleur="$l['proposition'] === 'admis' ? 'vert' : 'orange'">{{ Inscription::DECISIONS[$l['proposition']] ?? $l['proposition'] }}</x-ui.badge>@else<span class="text-gray-400">—</span>@endif
                    </td>
                    <td class="{{ Ui::TD }}">
                        <label for="decision-{{ $i->id }}" class="sr-only">Décision pour {{ $l['eleve']->prenom }}</label>
                        <div class="min-w-[11rem]">
                            <select id="decision-{{ $i->id }}" name="decisions[{{ $i->id }}][decision]" data-proposition="{{ $l['proposition'] }}" class="{{ Ui::CHAMP }}">
                                <option value="">À décider</option>
                                @foreach(Inscription::DECISIONS as $code => $libelle)<option value="{{ $code }}" @selected(old("decisions.$i->id.decision", $i->decision) === $code)>{{ $libelle }}</option>@endforeach
                            </select>
                        </div>
                        @if($i->decision_le)<span class="mt-1 block text-xs text-gray-500">Validée le {{ $i->decision_le->format('d/m/Y') }}</span>@endif
                    </td>
                    <td class="{{ Ui::TD }} hidden lg:table-cell">
                        <label for="motif-{{ $i->id }}" class="sr-only">Motif pour {{ $l['eleve']->prenom }}</label>
                        <div class="min-w-[10rem]"><input id="motif-{{ $i->id }}" name="decisions[{{ $i->id }}][motif]" value="{{ old("decisions.$i->id.motif", $i->decision_motif) }}" maxlength="255" class="{{ Ui::CHAMP }}"></div>
                    </td>
                </tr>
            @endforeach
            <x-slot:vide><x-ui.vide titre="Aucun élève" texte="Aucun élève inscrit dans cette classe pour cette année." /></x-slot:vide>
        </x-ui.tableau>

        @if($lignes->isNotEmpty())
            <div class="mt-6 flex justify-end"><x-ui.bouton type="submit">Enregistrer les décisions</x-ui.bouton></div>
        @endif
    </form>
@endif
@endsection
