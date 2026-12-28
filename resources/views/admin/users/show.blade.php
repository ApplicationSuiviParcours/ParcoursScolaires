@extends('layouts.app')

@php
    $libelles = ['administrateur' => 'Administrateur', 'comptable' => 'Comptable', 'enseignant' => 'Enseignant', 'eleve' => 'Élève', 'parent' => 'Parent'];
    $couleurs = ['administrateur' => 'primaire', 'comptable' => 'orange', 'enseignant' => 'vert'];
    $moi = $user->is(auth()->user());
    $protege = $moi || $dernierAdmin;
    $fiches = array_filter([
        $user->eleve ? ['Fiche élève', $user->eleve->prenom . ' ' . $user->eleve->nom . ' · ' . $user->eleve->matricule, route('admin.eleves.show', $user->eleve)] : null,
        $user->enseignant ? ['Fiche enseignant', $user->enseignant->prenom . ' ' . $user->enseignant->nom . ($user->enseignant->specialite ? ' · ' . $user->enseignant->specialite : ''), route('admin.enseignants.show', $user->enseignant)] : null,
        $user->parentEleve ? ['Fiche parent', $user->parentEleve->prenom . ' ' . $user->parentEleve->nom, route('admin.parents.show', $user->parentEleve)] : null,
    ]);
    $date = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->translatedFormat('d F Y à H:i') : null;
@endphp

@section('title', $user->name)
@section('sous-titre', $user->email)
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.users.index')">Retour</x-ui.bouton>
    <x-ui.bouton icone="crayon" :href="route('admin.users.edit', $user)">Modifier</x-ui.bouton>
@endsection

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6">
        <x-ui.carte>
            <div class="flex flex-col items-center text-center">
                <img src="{{ $user->photo_url }}" alt="" class="h-24 w-24 rounded-full object-cover">
                <p class="mt-3 text-lg font-semibold text-gray-900 dark:text-white">{{ $user->name }}</p>
                <p class="text-sm text-gray-500">{{ $user->email }}</p>
                <div class="mt-3 flex flex-wrap justify-center gap-1">
                    @forelse($user->roles as $r)
                        <x-ui.badge :couleur="$couleurs[$r->name] ?? 'gris'">{{ $libelles[$r->name] ?? ucfirst($r->name) }}</x-ui.badge>
                    @empty
                        <x-ui.badge couleur="rouge">Aucun rôle</x-ui.badge>
                    @endforelse
                </div>
                <div class="mt-2 flex flex-wrap justify-center gap-1">
                    @if($user->is_active)<x-ui.badge couleur="vert">Actif</x-ui.badge>@else<x-ui.badge>Inactif</x-ui.badge>@endif
                    @if($user->must_change_password)<x-ui.badge couleur="orange">Mot de passe provisoire</x-ui.badge>@endif
                    @if($moi)<x-ui.badge>vous</x-ui.badge>@endif
                </div>
            </div>
        </x-ui.carte>

        <x-ui.carte titre="Actions">
            <div class="space-y-3">
                <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" onsubmit="return confirm('Créer un nouveau mot de passe provisoire pour {{ e(addslashes($user->name)) }} ?')">
                    @csrf
                    <x-ui.bouton genre="secondaire" type="submit" class="w-full justify-center">Réinitialiser le mot de passe</x-ui.bouton>
                </form>
                @if($protege)
                    <p class="text-xs text-gray-500">{{ $moi ? 'Vous ne pouvez ni désactiver ni supprimer votre propre compte.' : 'C\'est le dernier administrateur actif : il ne peut être ni désactivé ni supprimé.' }}</p>
                @else
                    <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}">
                        @csrf @method('PATCH')
                        <x-ui.bouton genre="secondaire" type="submit" class="w-full justify-center">{{ $user->is_active ? 'Désactiver le compte' : 'Activer le compte' }}</x-ui.bouton>
                    </form>
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Supprimer le compte de {{ e(addslashes($user->name)) }} et sa fiche (élève, parent ou enseignant) ? Cette action est définitive.')">
                        @csrf @method('DELETE')
                        <x-ui.bouton genre="danger" type="submit" class="w-full justify-center">Supprimer le compte</x-ui.bouton>
                    </form>
                @endif
            </div>
        </x-ui.carte>
    </div>

    <div class="space-y-6 lg:col-span-2">
        <x-ui.carte titre="Compte">
            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-ui.info libelle="Créé le" :valeur="$date($user->created_at)" />
                <x-ui.info libelle="Dernière connexion" :valeur="$date($user->last_login_at) ?? 'jamais'" />
                <x-ui.info libelle="E-mail">
                    @if($user->email_verified_at)<x-ui.badge couleur="vert">Vérifié</x-ui.badge>@else<x-ui.badge couleur="orange">Non vérifié</x-ui.badge>@endif
                </x-ui.info>
                <x-ui.info libelle="Mot de passe" :valeur="$user->must_change_password ? 'Provisoire : à changer à la prochaine connexion' : 'Choisi par l\'utilisateur'" />
                <x-ui.info libelle="Notifications" :valeur="$user->notifications->count() . ($unreadNotificationsCount ? ' (' . $unreadNotificationsCount . ' non lue' . ($unreadNotificationsCount > 1 ? 's' : '') . ')' : '')" />
            </dl>
        </x-ui.carte>

        <x-ui.carte titre="Fiche reliée" sous-titre="Les informations scolaires se modifient depuis cette fiche.">
            @forelse($fiches as [$libelle, $texte, $lien])
                <a href="{{ $lien }}" class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 px-4 py-3 hover:border-primary-300 hover:bg-primary-50/50 dark:border-white/10 dark:hover:bg-primary-500/5 {{ $loop->first ? '' : 'mt-3' }}">
                    <span><span class="block text-sm text-gray-500">{{ $libelle }}</span><span class="block font-medium text-gray-900 dark:text-white">{{ $texte }}</span></span>
                    <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            @empty
                <x-ui.vide titre="Aucune fiche" texte="Ce compte n'est relié à aucun élève, parent ou enseignant." />
            @endforelse
        </x-ui.carte>
    </div>
</div>
@endsection
