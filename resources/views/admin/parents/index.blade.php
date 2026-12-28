@extends('layouts.app')

@php
    use App\Support\Ui;
    $liens = ['pere' => 'Père', 'mere' => 'Mère', 'tuteur' => 'Tuteur', 'autre' => 'Autre'];
    $actifs = [
        'search' => $search ? 'Recherche : « ' . $search . ' »' : null,
        'statut' => $statut !== null && $statut !== '' ? ($statut ? 'Actifs' : 'Inactifs') : null,
    ];
@endphp

@section('title', 'Parents')
@section('sous-titre', 'Les parents et tuteurs ; chacun suit ses enfants depuis l\'application mobile.')
@section('actions')
    <div class="relative" x-data="{ ouvert: false }" @click.outside="ouvert = false" @keydown.escape="ouvert = false">
        <x-ui.bouton genre="secondaire" icone="export" @click="ouvert = !ouvert" ::aria-expanded="ouvert">Exporter</x-ui.bouton>
        <div x-show="ouvert" x-cloak x-transition.opacity class="absolute right-0 z-20 mt-2 w-64 rounded-xl border border-gray-200 bg-white p-1 shadow-lg dark:border-white/10 dark:bg-[#1c2128]">
            @foreach([
                [route('admin.parents.exportCsv', request()->query()), 'Liste des parents (CSV)', 'Avec les filtres en cours'],
                [route('admin.parents.imprimer', request()->query()), 'Imprimer la liste', 'Avec les filtres en cours'],
                [route('admin.eleve-parents.export.excel'), 'Liens élève-parent (Excel)', 'Chaque enfant avec ses parents'],
                [route('admin.eleve-parents.export.pdf'), 'Liens élève-parent (PDF)', 'Chaque enfant avec ses parents'],
            ] as [$lien, $titre, $aide])
                <a href="{{ $lien }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-gray-100 dark:hover:bg-white/5">
                    <span class="block font-medium text-gray-900 dark:text-white">{{ $titre }}</span>
                    <span class="block text-xs text-gray-500">{{ $aide }}</span>
                </a>
            @endforeach
        </div>
    </div>
    <x-ui.bouton icone="plus" :href="route('admin.parents.create')">Nouveau parent</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Parents" :valeur="$stats['total']" />
    <x-ui.stat libelle="Actifs" :valeur="$stats['actifs']" />
    <x-ui.stat libelle="Avec un compte" :valeur="$stats['avec_compte']" />
    <x-ui.stat libelle="Reliés à un enfant" :valeur="$stats['avec_enfants']" :aide="$stats['total'] - $stats['avec_enfants'] > 0 ? ($stats['total'] - $stats['avec_enfants']) . ' sans enfant' : null" />
</div>

<x-ui.tableau :liste="$parents" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Nom, prénom, e-mail…" />
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['search' => 1])))">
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
        <th class="{{ Ui::TH }}">Parent</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Contact</th>
        <th class="{{ Ui::TH }}">Enfants</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell">Compte</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($parents as $parent)
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                <div class="flex items-center gap-3">
                    @if($parent->photo)
                        <img src="{{ Storage::url($parent->photo) }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
                    @else
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300" aria-hidden="true">{{ mb_strtoupper(mb_substr($parent->prenom, 0, 1) . mb_substr($parent->nom, 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0">
                        <a href="{{ route('admin.parents.show', $parent) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $parent->nom }} {{ $parent->prenom }}</a>
                        <p class="text-xs text-gray-500">{{ $parent->profession ?: $parent->matricule }}</p>
                    </div>
                </div>
            </td>
            <td class="{{ Ui::TD }} hidden md:table-cell">
                <p>{{ $parent->telephone ?: '—' }}</p>
                @if($parent->email)<p class="text-xs text-gray-500">{{ $parent->email }}</p>@endif
            </td>
            <td class="{{ Ui::TD }}">
                <div class="flex flex-wrap gap-1">
                    @forelse($parent->eleves as $enfant)
                        <x-ui.badge>{{ $enfant->prenom }} · {{ $liens[$enfant->pivot->lien_parental] ?? ucfirst($enfant->pivot->lien_parental) }}</x-ui.badge>
                    @empty
                        <span class="text-xs text-gray-400">aucun</span>
                    @endforelse
                </div>
            </td>
            <td class="{{ Ui::TD }} hidden lg:table-cell">
                <div class="flex flex-wrap gap-1">
                    @if($parent->statut)<x-ui.badge couleur="vert">Actif</x-ui.badge>@else<x-ui.badge couleur="gris">Inactif</x-ui.badge>@endif
                    @if($parent->user?->must_change_password)<x-ui.badge couleur="orange">Mot de passe provisoire</x-ui.badge>@endif
                </div>
            </td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('admin.parents.show', $parent)" icone="voir" titre="Voir" />
                <x-ui.action :href="route('admin.parents.edit', $parent)" icone="modifier" titre="Modifier" />
                <form method="POST" action="{{ route('admin.parents.destroy', $parent) }}" class="inline" onsubmit="return confirm('Supprimer {{ e(addslashes($parent->prenom . ' ' . $parent->nom)) }} ? Ses liens avec les élèves seront retirés.')">
                    @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                </form>
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucun parent ne correspond' : 'Aucun parent'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'Ajoutez les parents pour qu\'ils suivent leurs enfants.'">
            @unless(array_filter($actifs))<x-ui.bouton icone="plus" :href="route('admin.parents.create')">Nouveau parent</x-ui.bouton>@endunless
        </x-ui.vide>
    </x-slot:vide>
</x-ui.tableau>
@endsection
