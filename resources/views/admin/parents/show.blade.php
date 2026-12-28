@extends('layouts.app')

@php
    use App\Support\Ui;
    $p = $parent;
    $liens = ['pere' => 'Père', 'mere' => 'Mère', 'tuteur' => 'Tuteur', 'autre' => 'Autre'];
@endphp

@section('title', $p->prenom . ' ' . $p->nom)
@section('sous-titre', collect([$p->profession ?: 'Parent', 'matricule ' . $p->matricule])->implode(' · '))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.parents.index')">Tous les parents</x-ui.bouton>
    <x-ui.bouton :href="route('admin.parents.edit', $p)">Modifier</x-ui.bouton>
@endsection

@section('content')
@if($p->user?->must_change_password)
    <x-ui.alerte type="attention" class="mb-6">{{ $p->prenom }} n'a pas encore remplacé son mot de passe provisoire.</x-ui.alerte>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6">
        <x-ui.carte>
            <div class="flex items-center gap-4">
                @if($p->photo)
                    <img src="{{ Storage::url($p->photo) }}" alt="" class="h-16 w-16 rounded-full object-cover">
                @else
                    <span class="flex h-16 w-16 items-center justify-center rounded-full bg-primary-600 text-lg font-semibold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($p->prenom, 0, 1) . mb_substr($p->nom, 0, 1)) }}</span>
                @endif
                <div>
                    <p class="font-semibold text-gray-900 dark:text-white">{{ $p->prenom }} {{ $p->nom }}</p>
                    <div class="mt-1">@if($p->statut)<x-ui.badge couleur="vert">Actif</x-ui.badge>@else<x-ui.badge couleur="gris">Inactif</x-ui.badge>@endif</div>
                </div>
            </div>
            <dl class="mt-5 space-y-4 border-t border-gray-100 pt-5 dark:border-white/10">
                <x-ui.info libelle="Téléphone" :valeur="$p->telephone" />
                <x-ui.info libelle="E-mail" :valeur="$p->email" />
                <x-ui.info libelle="Identifiant de connexion" :valeur="$p->user?->email" />
                <x-ui.info libelle="Genre" :valeur="['m' => 'Homme', 'f' => 'Femme'][$p->genre] ?? null" />
                <x-ui.info libelle="Naissance" :valeur="$p->date_naissance ? $p->date_naissance->format('d/m/Y') . ($p->lieu_naissance ? ' à ' . $p->lieu_naissance : '') : null" />
                <x-ui.info libelle="Adresse" :valeur="$p->adresse" />
                <x-ui.info libelle="Dernière connexion" :valeur="$p->user ? ($p->user->last_login_at ? \Illuminate\Support\Carbon::parse($p->user->last_login_at)->diffForHumans() : 'jamais') : null" />
            </dl>
        </x-ui.carte>

        @if($p->user)
            <x-ui.carte titre="Mot de passe" sous-titre="En cas d'oubli : un mot de passe provisoire est créé, à changer à la prochaine connexion.">
                <form method="POST" action="{{ route('admin.users.reset-password', $p->user) }}" onsubmit="return confirm('Créer un nouveau mot de passe provisoire pour {{ e(addslashes($p->prenom)) }} ?')">
                    @csrf <x-ui.bouton genre="secondaire" taille="petit" type="submit">Réinitialiser le mot de passe</x-ui.bouton>
                </form>
            </x-ui.carte>
        @endif

        @if($p->notes)
            <x-ui.carte titre="Remarques"><p class="whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $p->notes }}</p></x-ui.carte>
        @endif
    </div>

    <div class="lg:col-span-2">
        <x-ui.tableau>
            <x-slot:outils>
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Enfants</h2>
                <span class="text-sm text-gray-500">{{ $relations->count() }}</span>
            </x-slot:outils>
            <x-slot:tete><th class="{{ Ui::TH }}">Élève</th><th class="{{ Ui::TH }}">Lien</th><th class="{{ Ui::TH }}">Classe</th><th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th></x-slot:tete>
            @forelse($relations as $r)
                @php $inscription = $r->eleve?->inscriptions->first(); @endphp
                <tr>
                    <td class="{{ Ui::TD }}">
                        @if($r->eleve)
                            <a href="{{ route('admin.eleves.show', $r->eleve) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $r->eleve->nom }} {{ $r->eleve->prenom }}</a>
                            <p class="text-xs text-gray-500">{{ $r->eleve->matricule }}</p>
                        @else — @endif
                    </td>
                    <td class="{{ Ui::TD }}"><x-ui.badge>{{ $liens[$r->lien_parental] ?? ucfirst($r->lien_parental) }}</x-ui.badge></td>
                    <td class="{{ Ui::TD }}">{{ $inscription?->classe?->nom ?? '—' }}</td>
                    <td class="{{ Ui::TD }} text-right">@if($r->eleve)<x-ui.action :href="route('admin.eleves.show', $r->eleve)" icone="voir" titre="Voir l'élève" />@endif</td>
                </tr>
            @empty
                <tr><td colspan="4"><x-ui.vide titre="Aucun enfant relié" texte="Reliez ce parent à ses enfants pour qu'il suive leurs notes et absences.">
                    <x-ui.bouton taille="petit" :href="route('admin.parents.edit', $p)">Relier des enfants</x-ui.bouton>
                </x-ui.vide></td></tr>
            @endforelse
        </x-ui.tableau>
    </div>
</div>
@endsection
