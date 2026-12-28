@extends('layouts.app')

@php
    use App\Support\Ui;
    $libelles = ['administrateur' => 'Administrateur', 'comptable' => 'Comptable', 'enseignant' => 'Enseignant', 'eleve' => 'Élève', 'parent' => 'Parent'];
    $couleurs = ['administrateur' => 'primaire', 'comptable' => 'orange', 'enseignant' => 'vert'];
    $actifs = [
        'search' => $search ? 'Recherche : « ' . $search . ' »' : null,
        'role' => $roleFilter ? 'Rôle : ' . ($libelles[$roleFilter] ?? $roleFilter) : null,
        'status' => ['active' => 'Actifs', 'inactive' => 'Inactifs'][$statusFilter] ?? null,
    ];
@endphp

@section('title', 'Utilisateurs')
@section('sous-titre', 'Tous les comptes de connexion de l\'école. Les élèves, parents et enseignants se gèrent de préférence depuis leur propre fiche.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.users.export')">Exporter</x-ui.bouton>
    <x-ui.bouton icone="plus" :href="route('admin.users.create')">Nouvel utilisateur</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
    @foreach([['administrateur', $adminUsers, 'Administrateurs'], ['enseignant', $enseignantUsers, 'Enseignants'], ['eleve', $eleveUsers, 'Élèves'], ['parent', $parentUsers, 'Parents']] as [$code, $nombre, $libelle])
        <x-ui.stat :libelle="$libelle" :valeur="$nombre" :lien="route('admin.users.index', ['role' => $code])" />
    @endforeach
    <x-ui.stat libelle="Comptes inactifs" :valeur="$inactiveUsers" :aide="$stats['never_logged_in'] . ' jamais connecté(s)'" :lien="route('admin.users.index', ['status' => 'inactive'])" />
</div>

<x-ui.tableau :liste="$users" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Nom ou e-mail…" />
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['search' => 1])))">
            <x-ui.champ label="Rôle" nom="role">
                <select id="role" name="role" class="{{ Ui::CHAMP }}"><option value="">Tous</option>
                    @foreach($roles as $r)<option value="{{ $r->name }}" @selected($roleFilter === $r->name)>{{ $libelles[$r->name] ?? ucfirst($r->name) }}</option>@endforeach
                </select>
            </x-ui.champ>
            <x-ui.champ label="Statut" nom="status">
                <select id="status" name="status" class="{{ Ui::CHAMP }}"><option value="">Tous</option>
                    <option value="active" @selected($statusFilter === 'active')>Actifs</option><option value="inactive" @selected($statusFilter === 'inactive')>Inactifs</option>
                </select>
            </x-ui.champ>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Utilisateur</th>
        <th class="{{ Ui::TH }}">Rôle</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell">Dernière connexion</th>
        <th class="{{ Ui::TH }}">Compte</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($users as $u)
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                <div class="flex items-center gap-3">
                    <img src="{{ $u->photo_url }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
                    <div class="min-w-0">
                        <a href="{{ route('admin.users.show', $u) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $u->name }}</a>
                        @if($u->is(auth()->user()))<x-ui.badge>vous</x-ui.badge>@endif
                        <p class="truncate text-xs text-gray-500">{{ $u->email }}</p>
                    </div>
                </div>
            </td>
            <td class="{{ Ui::TD }}"><div class="flex flex-wrap gap-1">@foreach($u->roles as $r)<x-ui.badge :couleur="$couleurs[$r->name] ?? 'gris'">{{ $libelles[$r->name] ?? ucfirst($r->name) }}</x-ui.badge>@endforeach</div></td>
            <td class="{{ Ui::TD }} hidden whitespace-nowrap lg:table-cell">{{ $u->last_login_at ? \Illuminate\Support\Carbon::parse($u->last_login_at)->diffForHumans() : 'jamais' }}</td>
            <td class="{{ Ui::TD }}">
                <div class="flex flex-wrap gap-1">
                    @if($u->is_active)<x-ui.badge couleur="vert">Actif</x-ui.badge>@else<x-ui.badge>Inactif</x-ui.badge>@endif
                    @if($u->must_change_password)<x-ui.badge couleur="orange">Mot de passe provisoire</x-ui.badge>@endif
                </div>
            </td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('admin.users.show', $u)" icone="voir" titre="Voir" />
                <x-ui.action :href="route('admin.users.edit', $u)" icone="modifier" titre="Modifier" />
                @unless($u->is(auth()->user()))
                    <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}" class="inline">
                        @csrf @method('PATCH') <x-ui.action type="submit" icone="activer" :titre="$u->is_active ? 'Désactiver' : 'Activer'" />
                    </form>
                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Supprimer le compte de {{ e(addslashes($u->name)) }} et sa fiche (élève, parent ou enseignant) ?')">
                        @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                    </form>
                @endunless
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucun utilisateur ne correspond' : 'Aucun utilisateur'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : null" />
    </x-slot:vide>
</x-ui.tableau>
@endsection
