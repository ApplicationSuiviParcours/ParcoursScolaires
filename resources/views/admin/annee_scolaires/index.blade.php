@extends('layouts.app')

@php
    use App\Support\Ui;
    $actifs = [
        'search' => request('search') ? 'Recherche : « ' . request('search') . ' »' : null,
        'active' => ['oui' => 'Active', 'non' => 'Non active'][request('active')] ?? null,
        'date_debut_min' => request('date_debut_min') ? 'Début après le ' . \Illuminate\Support\Carbon::parse(request('date_debut_min'))->format('d/m/Y') : null,
        'date_debut_max' => request('date_debut_max') ? 'Début avant le ' . \Illuminate\Support\Carbon::parse(request('date_debut_max'))->format('d/m/Y') : null,
    ];
    $enCours = $stats['annee_en_cours'];
@endphp

@section('title', 'Années scolaires')
@section('sous-titre', $enCours ? 'Année en cours : ' . $enCours->nom . '. Une seule année est active à la fois.' : 'Aucune année n\'est active : activez-en une pour ouvrir les inscriptions.')
@section('actions')
    <x-ui.bouton icone="plus" :href="route('admin.annee_scolaires.create')">Nouvelle année</x-ui.bouton>
@endsection

@section('content')
@if(! $enCours)
    <x-ui.alerte type="attention" class="mb-6">Aucune année scolaire n'est active. Les inscriptions, l'appel et les notes ont besoin d'une année active.</x-ui.alerte>
@elseif($enCours->date_fin?->isPast())
    <x-ui.alerte type="attention" class="mb-6">L'année active ({{ $enCours->nom }}) est terminée depuis le {{ $enCours->date_fin->translatedFormat('d F Y') }}. Créez la nouvelle année puis activez-la pour lancer les réinscriptions.</x-ui.alerte>
@endif

<x-ui.tableau :liste="$anneeScolaires" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Nom de l'année…" />
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['search' => 1])))">
            <x-ui.champ label="État" nom="active">
                <select id="active" name="active" class="{{ Ui::CHAMP }}">
                    <option value="">Toutes</option>
                    <option value="oui" @selected(request('active') === 'oui')>Active</option>
                    <option value="non" @selected(request('active') === 'non')>Non active</option>
                </select>
            </x-ui.champ>
            <div class="grid grid-cols-2 gap-3">
                <x-ui.champ label="Début après le" nom="date_debut_min"><input id="date_debut_min" type="date" name="date_debut_min" value="{{ request('date_debut_min') }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
                <x-ui.champ label="Début avant le" nom="date_debut_max"><input id="date_debut_max" type="date" name="date_debut_max" value="{{ request('date_debut_max') }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
            </div>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Année</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Période</th>
        <th class="{{ Ui::TH }} text-right">Inscriptions</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell text-right">Évaluations</th>
        <th class="{{ Ui::TH }}">État</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($anneeScolaires as $annee)
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}"><a href="{{ route('admin.annee_scolaires.show', $annee) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $annee->nom }}</a></td>
            <td class="{{ Ui::TD }} hidden whitespace-nowrap md:table-cell">{{ $annee->date_debut?->format('d/m/Y') }} → {{ $annee->date_fin?->format('d/m/Y') }}</td>
            <td class="{{ Ui::TD }} text-right tabular-nums">{{ $annee->inscriptions_count }}</td>
            <td class="{{ Ui::TD }} hidden text-right tabular-nums lg:table-cell">{{ $annee->evaluations_count }}</td>
            <td class="{{ Ui::TD }}">
                @if($annee->active)<x-ui.badge couleur="vert">Active</x-ui.badge>
                @elseif($annee->date_fin && $annee->date_fin->isPast())<x-ui.badge couleur="gris">Terminée</x-ui.badge>
                @else<x-ui.badge couleur="orange">Non active</x-ui.badge>@endif
            </td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                @unless($annee->active)
                    <form method="POST" action="{{ route('admin.annee_scolaires.activate', $annee) }}" class="inline" onsubmit="return confirm('Faire de {{ $annee->nom }} l\'année en cours ? L\'année active actuelle sera désactivée.')">
                        @csrf <x-ui.action type="submit" icone="activer" titre="Activer cette année" />
                    </form>
                @endunless
                <x-ui.action :href="route('admin.annee_scolaires.show', $annee)" icone="voir" titre="Voir" />
                <x-ui.action :href="route('admin.annee_scolaires.edit', $annee)" icone="modifier" titre="Modifier" />
                @if(! $annee->active && ! $annee->inscriptions_count && ! $annee->evaluations_count)
                    <form method="POST" action="{{ route('admin.annee_scolaires.destroy', $annee) }}" class="inline" onsubmit="return confirm('Supprimer l\'année {{ $annee->nom }} ?')">
                        @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                    </form>
                @endif
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucune année ne correspond' : 'Aucune année scolaire'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'Créez la première année scolaire, puis activez-la.'">
            @unless(array_filter($actifs))<x-ui.bouton icone="plus" :href="route('admin.annee_scolaires.create')">Nouvelle année</x-ui.bouton>@endunless
        </x-ui.vide>
    </x-slot:vide>
</x-ui.tableau>
@endsection
