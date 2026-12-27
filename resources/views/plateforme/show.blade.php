@extends('layouts.app')

@section('title', $etablissement->nom)

@php($champ = 'w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white')

@section('content')
<div class="space-y-6">
    <a href="{{ route('plateforme.etablissements.index') }}" class="inline-block text-sm font-medium text-blue-900 dark:text-gray-500 hover:underline">← Tous les établissements</a>

    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-900">{{ $etablissement->nom }}</h2>
                <div class="mt-2">@include('plateforme.etat', ['actif' => $etablissement->actif])</div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('plateforme.etablissements.edit', $etablissement) }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Modifier</a>
                <form method="POST" action="{{ route('plateforme.etablissements.basculer', $etablissement) }}"
                    @if($etablissement->actif) onsubmit="return confirm('Désactiver cet établissement ? Tous ses utilisateurs perdront l\'accès immédiatement. Les données sont conservées.')" @endif>
                    @csrf @method('PATCH')
                    <button class="px-4 py-2 text-sm font-semibold rounded-lg border {{ $etablissement->actif ? 'border-red-300 text-red-700 hover:bg-red-50' : 'border-green-300 text-green-800 hover:bg-green-50' }}">{{ $etablissement->actif ? 'Désactiver' : 'Réactiver' }}</button>
                </form>
            </div>
        </div>

        <dl class="mt-6 grid grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-4 text-sm">
            @foreach([
                'Élèves' => $etablissement->eleves_count, 'Enseignants' => $etablissement->enseignants_count,
                'Parents' => $etablissement->parents_count, 'Classes' => $etablissement->classes_count,
                'Préfixe des matricules' => $etablissement->prefixe_matricule, 'Sigle' => $etablissement->sigle,
                'Type' => $etablissement->type_libelle, 'Ville' => $etablissement->ville, 'Adresse' => $etablissement->adresse,
                'Téléphone' => $etablissement->telephone, 'E-mail' => $etablissement->email,
                'Numéro d\'autorisation' => $etablissement->numero_autorisation,
            ] as $libelle => $valeur)
                <div class="min-w-0">
                    <dt class="text-xs text-gray-600">{{ $libelle }}</dt>
                    <dd class="font-semibold text-gray-900 break-words">{{ $valeur ?? '—' }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    @include('plateforme._abonnement')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <section class="lg:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm">
            <h3 class="px-5 sm:px-6 py-4 text-base font-bold text-gray-900 border-b border-gray-200">Comptes de gestion</h3>
            <ul class="divide-y divide-gray-100">
                @forelse($comptes as $compte)
                    <li class="px-5 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-900">{{ $compte->name }} <span class="font-normal text-gray-600">· {{ $compte->getRoleLibelle() }}</span></p>
                            <p class="text-sm text-gray-600 break-all">{{ $compte->email }}</p>
                            <p class="text-xs text-gray-600">{{ $compte->last_login_at ? 'Dernière connexion le ' . \Carbon\Carbon::parse($compte->last_login_at)->format('d/m/Y à H:i') : 'Jamais connecté' }}@unless($compte->is_active) · <span class="font-semibold text-red-700">Désactivé</span>@endunless</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('plateforme.comptes.mot-de-passe', [$etablissement, $compte]) }}" onsubmit="return confirm('Créer un nouveau mot de passe ? L\'ancien ne fonctionnera plus.')">
                                @csrf
                                <button class="px-3 py-1.5 text-xs font-semibold text-blue-900 border border-blue-200 rounded-lg hover:bg-blue-50">Nouveau mot de passe</button>
                            </form>
                            <form method="POST" action="{{ route('plateforme.comptes.basculer', [$etablissement, $compte]) }}">
                                @csrf @method('PATCH')
                                <button class="px-3 py-1.5 text-xs font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">{{ $compte->is_active ? 'Désactiver' : 'Réactiver' }}</button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="px-5 sm:px-6 py-8 text-sm text-gray-600">Aucun compte : personne ne peut encore gérer cet établissement.</li>
                @endforelse
            </ul>
        </section>

        <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6">
            <h3 class="text-base font-bold text-gray-900">Ajouter un compte</h3>
            <form method="POST" action="{{ route('plateforme.comptes.store', $etablissement) }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="name" class="block mb-1 text-sm font-semibold text-gray-700">Nom complet</label>
                    <input id="name" name="name" value="{{ old('name') }}" required class="{{ $champ }}">
                    @error('name', 'compte')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="block mb-1 text-sm font-semibold text-gray-700">E-mail de connexion</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="{{ $champ }}">
                    @error('email', 'compte')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="role" class="block mb-1 text-sm font-semibold text-gray-700">Rôle</label>
                    <select id="role" name="role" class="{{ $champ }}">
                        <option value="administrateur" @selected(old('role') !== 'comptable')>Administrateur</option>
                        <option value="comptable" @selected(old('role') === 'comptable')>Comptable</option>
                    </select>
                    @error('role', 'compte')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <button class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Créer le compte</button>
                <p class="text-xs text-gray-600">Un mot de passe provisoire s'affichera une seule fois, à transmettre à la personne.</p>
            </form>
        </section>
    </div>

    @if($etablissement->supprimable())
        <form method="POST" action="{{ route('plateforme.etablissements.destroy', $etablissement) }}" onsubmit="return confirm('Supprimer définitivement cet établissement et ses comptes ?')" class="text-right">
            @csrf @method('DELETE')
            <button class="text-sm font-medium text-red-700 dark:text-red-300 hover:underline">Supprimer cet établissement vide</button>
        </form>
    @endif
</div>
@endsection
