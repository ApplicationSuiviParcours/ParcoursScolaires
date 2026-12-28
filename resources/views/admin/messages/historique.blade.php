@extends('layouts.app')

@php
    use App\Support\Ui;
    $types = ['info' => ['Information', 'primaire'], 'success' => ['Bonne nouvelle', 'vert'], 'warning' => ['Attention', 'orange'], 'error' => ['Urgent', 'rouge']];
    $actifs = [
        'search' => request('search') ? 'Recherche : « ' . request('search') . ' »' : null,
        'type' => isset($types[request('type')]) ? 'Ton : ' . $types[request('type')][0] : null,
        'statut' => ['lu' => 'Lues', 'non_lu' => 'Non lues'][request('statut')] ?? null,
    ];
@endphp

@section('title', 'Historique des notifications')
@section('sous-titre', 'Toutes les notifications reçues par les comptes de l\'école, envoyées à la main ou automatiquement.')
@section('actions')
    <x-ui.bouton icone="plus" :href="route('admin.messages.index')">Nouveau message</x-ui.bouton>
@endsection

@section('content')
<x-ui.tableau :liste="$notifications" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Titre ou contenu…" />
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['search' => 1])))">
            <x-ui.champ label="Ton" nom="type">
                <select id="type" name="type" class="{{ Ui::CHAMP }}"><option value="">Tous</option>@foreach($types as $code => [$libelle])<option value="{{ $code }}" @selected(request('type') === $code)>{{ $libelle }}</option>@endforeach</select>
            </x-ui.champ>
            <x-ui.champ label="Lecture" nom="statut">
                <select id="statut" name="statut" class="{{ Ui::CHAMP }}"><option value="">Toutes</option><option value="lu" @selected(request('statut') === 'lu')>Lues</option><option value="non_lu" @selected(request('statut') === 'non_lu')>Non lues</option></select>
            </x-ui.champ>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Destinataire</th>
        <th class="{{ Ui::TH }}">Notification</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Lecture</th>
        <th class="{{ Ui::TH }} hidden sm:table-cell">Envoyée</th>
    </x-slot:tete>

    @foreach($notifications as $notif)
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                <p class="font-medium text-gray-900 dark:text-white">{{ $notif->user?->name ?? 'Compte supprimé' }}</p>
                <p class="text-xs text-gray-500">{{ $notif->user?->email }}</p>
            </td>
            <td class="{{ Ui::TD }} max-w-md">
                <div class="flex items-center gap-2">
                    <x-ui.badge :couleur="$types[$notif->type][1] ?? 'gris'">{{ $types[$notif->type][0] ?? ucfirst($notif->type) }}</x-ui.badge>
                    <span class="truncate font-medium text-gray-900 dark:text-white">{{ $notif->title }}</span>
                </div>
                <p class="mt-0.5 line-clamp-2 text-xs text-gray-500">{{ $notif->message }}</p>
            </td>
            <td class="{{ Ui::TD }} hidden md:table-cell">@if($notif->read)<x-ui.badge couleur="vert">Lue</x-ui.badge>@else<x-ui.badge>Non lue</x-ui.badge>@endif</td>
            <td class="{{ Ui::TD }} hidden whitespace-nowrap sm:table-cell" title="{{ $notif->created_at?->format('d/m/Y H:i') }}">{{ $notif->created_at?->diffForHumans() }}</td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucune notification ne correspond' : 'Aucune notification'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : null" />
    </x-slot:vide>
</x-ui.tableau>
@endsection
