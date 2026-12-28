@extends('layouts.app')

@php
    use App\Support\Ui;
    $actifs = [
        'q' => request('q') ? 'Recherche : « ' . request('q') . ' »' : null,
        'matiere' => request('matiere') ? 'Matière : ' . $matieres->firstWhere('id', (int) request('matiere'))?->nom : null,
        'classe' => request('classe') ? 'Classe : ' . $classes->firstWhere('id', (int) request('classe'))?->nom : null,
        'etat' => request('etat') === 'masque' ? 'Masqués seulement' : null,
    ];
@endphp

@section('title', 'Cours')
@section('sous-titre', 'Les cours déposés par les enseignants. Vous pouvez masquer un cours qui pose problème : l\'enseignant est prévenu avec votre motif.')

@section('content')
@error('motif')<x-ui.alerte type="erreur" class="mb-6">{{ $message }}</x-ui.alerte>@enderror

<x-ui.tableau :liste="$cours" :actifs="$actifs" x-data="{ masquer: null }">
    <x-slot:outils>
        <x-ui.recherche nom="q" texte="Titre ou description…" />
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['q' => 1])))">
            <x-ui.champ label="Matière" nom="matiere">
                <select id="matiere" name="matiere" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>@foreach($matieres as $m)<option value="{{ $m->id }}" @selected(request('matiere') == $m->id)>{{ $m->nom }}</option>@endforeach</select>
            </x-ui.champ>
            <x-ui.champ label="Classe" nom="classe">
                <select id="classe" name="classe" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected(request('classe') == $c->id)>{{ $c->nom }}</option>@endforeach</select>
            </x-ui.champ>
            <x-ui.champ label="État" nom="etat">
                <select id="etat" name="etat" class="{{ Ui::CHAMP }}"><option value="">Tous</option><option value="masque" @selected(request('etat') === 'masque')>Masqués</option></select>
            </x-ui.champ>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Cours</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Enseignant</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell">Classes</th>
        <th class="{{ Ui::TH }}">État</th>
        <th class="{{ Ui::TH }} hidden text-right sm:table-cell">Ouvertures</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($cours as $c)
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                <a href="{{ route('cours.fichier', $c->id) }}" target="_blank" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $c->titre }}</a>
                <p class="text-xs text-gray-500">{{ collect([$c->matiere?->nom, $c->anneeScolaire?->nom, $c->taille_lisible])->filter()->implode(' · ') }}</p>
                @if($c->masque_le)<p class="mt-1 text-xs text-red-600 dark:text-red-400">Masqué par {{ $c->masque_par }} : {{ $c->masque_motif }}</p>@endif
            </td>
            <td class="{{ Ui::TD }} hidden md:table-cell">{{ $c->enseignant?->prenom }} {{ $c->enseignant?->nom }}</td>
            <td class="{{ Ui::TD }} hidden lg:table-cell">{{ $c->classes->pluck('nom')->implode(', ') ?: '—' }}</td>
            <td class="{{ Ui::TD }}">@include('enseignant.cours._etat')</td>
            <td class="{{ Ui::TD }} hidden text-right tabular-nums sm:table-cell">{{ $c->consultations_count }}</td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('cours.fichier', $c->id)" icone="voir" titre="Ouvrir" target="_blank" />
                @if($c->masque_le)
                    <form method="POST" action="{{ route('admin.cours.masquer', $c) }}" class="inline">@csrf @method('PATCH')<x-ui.action type="submit" icone="publier" titre="Réafficher" /></form>
                @else
                    <x-ui.action icone="depublier" titre="Masquer" danger @click="masquer = masquer === {{ $c->id }} ? null : {{ $c->id }}" />
                @endif
            </td>
        </tr>
        @unless($c->masque_le)
            <tr x-show="masquer === {{ $c->id }}" x-cloak class="bg-gray-50/70 dark:bg-white/[0.02]">
                <td colspan="6" class="px-4 py-3">
                    <form method="POST" action="{{ route('admin.cours.masquer', $c) }}" class="flex flex-col gap-2 sm:flex-row">
                        @csrf @method('PATCH')
                        <label for="motif-{{ $c->id }}" class="sr-only">Motif</label>
                        <input id="motif-{{ $c->id }}" name="motif" required minlength="5" maxlength="255" placeholder="Motif, envoyé à l'enseignant" class="{{ Ui::CHAMP }} sm:flex-1">
                        <x-ui.bouton genre="danger" type="submit">Masquer ce cours</x-ui.bouton>
                    </form>
                </td>
            </tr>
        @endunless
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucun cours ne correspond' : 'Aucun cours'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'Les enseignants déposent leurs cours depuis leur espace, menu « Mes cours ».'" />
    </x-slot:vide>
</x-ui.tableau>

<form method="POST" action="{{ route('admin.cours.reglages') }}" class="{{ Ui::CARTE }} mt-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
    @csrf @method('PUT')
    <x-ui.interrupteur nom="cours_notifier_parents" :valeur="(bool) \App\Models\Etablissement::courant()->cours_notifier_parents" label="Prévenir aussi les parents" aide="Les parents reçoivent une notification quand un cours est publié pour la classe de leur enfant." />
    <x-ui.bouton genre="secondaire" type="submit">Enregistrer</x-ui.bouton>
</form>
@endsection
