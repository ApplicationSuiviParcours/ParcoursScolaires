@extends('layouts.app')

@php
    use App\Support\Ui;
    $actifs = [
        'search' => $search ? 'Recherche : « ' . $search . ' »' : null,
        'specialite' => $specialite ? 'Spécialité : ' . $specialite : null,
        'statut' => $statut !== null && $statut !== '' ? ($statut ? 'Actifs' : 'Inactifs') : null,
    ];
@endphp

@section('title', 'Enseignants')
@section('sous-titre', 'Le personnel enseignant ; chacun se connecte à l\'espace enseignant avec son e-mail.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.enseignants.exportCsv')">CSV</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.enseignants.exportPdf')">PDF</x-ui.bouton>
    <x-ui.bouton icone="plus" :href="route('admin.enseignants.create')">Nouvel enseignant</x-ui.bouton>
@endsection

@section('content')
<x-ui.tableau :liste="$enseignants" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Nom, prénom, matricule…" />
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['search' => 1])))">
            <x-ui.champ label="Spécialité" nom="specialite">
                <select id="specialite" name="specialite" class="{{ Ui::CHAMP }}">
                    <option value="">Toutes</option>
                    @foreach($specialites as $s)<option @selected($specialite === $s)>{{ $s }}</option>@endforeach
                </select>
            </x-ui.champ>
            <x-ui.champ label="Statut" nom="statut">
                <select id="statut" name="statut" class="{{ Ui::CHAMP }}">
                    <option value="">Tous</option>
                    <option value="1" @selected($statut === '1')>Actifs</option>
                    <option value="0" @selected($statut === '0')>Inactifs</option>
                </select>
            </x-ui.champ>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Enseignant</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Spécialité</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell">Contact</th>
        <th class="{{ Ui::TH }}">Compte</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($enseignants as $enseignant)
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                <div class="flex items-center gap-3">
                    @if($enseignant->photo)
                        <img class="h-9 w-9 shrink-0 rounded-full object-cover" src="{{ Storage::url($enseignant->photo) }}" alt="">
                    @else
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300" aria-hidden="true">{{ mb_strtoupper(mb_substr($enseignant->prenom, 0, 1) . mb_substr($enseignant->nom, 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0">
                        <a href="{{ route('admin.enseignants.show', $enseignant) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $enseignant->nom }} {{ $enseignant->prenom }}</a>
                        <p class="font-mono text-xs text-gray-500">{{ $enseignant->matricule }}</p>
                    </div>
                </div>
            </td>
            <td class="{{ Ui::TD }} hidden md:table-cell">{{ $enseignant->specialite ?: '—' }}</td>
            <td class="{{ Ui::TD }} hidden lg:table-cell">
                <p>{{ $enseignant->telephone ?: '—' }}</p>
                <p class="max-w-[14rem] truncate text-xs text-gray-500" title="{{ $enseignant->email }}">{{ $enseignant->email }}</p>
            </td>
            <td class="{{ Ui::TD }}">
                <div class="flex flex-wrap gap-1">
                    @if($enseignant->statut)<x-ui.badge couleur="vert">Actif</x-ui.badge>@else<x-ui.badge couleur="gris">Inactif</x-ui.badge>@endif
                    @if($enseignant->user?->must_change_password)<x-ui.badge couleur="orange">Mot de passe provisoire</x-ui.badge>@endif
                </div>
            </td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('admin.enseignants.show', $enseignant)" icone="voir" titre="Voir" />
                <x-ui.action :href="route('admin.enseignants.edit', $enseignant)" icone="modifier" titre="Modifier" />
                <form method="POST" action="{{ route('admin.enseignants.destroy', $enseignant) }}" class="inline" onsubmit="return confirm('Supprimer {{ e(addslashes($enseignant->prenom . ' ' . $enseignant->nom)) }} ? Impossible s\'il a des évaluations.')">
                    @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                </form>
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucun enseignant ne correspond' : 'Aucun enseignant'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'Ajoutez vos enseignants : leur compte de connexion est créé en même temps.'">
            @unless(array_filter($actifs))<x-ui.bouton icone="plus" :href="route('admin.enseignants.create')">Nouvel enseignant</x-ui.bouton>@endunless
        </x-ui.vide>
    </x-slot:vide>
</x-ui.tableau>
@endsection
