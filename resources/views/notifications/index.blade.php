@extends('layouts.app')

@php
    use App\Support\Ui;
    $types = ['info' => ['Information', 'primaire', 'bg-blue-500'], 'success' => ['Bonne nouvelle', 'vert', 'bg-green-500'], 'warning' => ['Attention', 'orange', 'bg-amber-500'], 'error' => ['Urgent', 'rouge', 'bg-red-500']];
    $actifs = [
        'statut' => ['non_lu' => 'Non lues', 'lu' => 'Lues'][request('statut')] ?? null,
        'type' => isset($types[request('type')]) ? 'Ton : ' . $types[request('type')][0] : null,
    ];
@endphp

@section('title', 'Mes notifications')
@section('sous-titre', $unreadCount ? $unreadCount . ' non lue(s) sur ' . $notifications->total() : $notifications->total() . ' notification(s), toutes lues')
@section('actions')
    @if($unreadCount)
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf <x-ui.bouton genre="secondaire" type="submit">Tout marquer comme lu</x-ui.bouton></form>
    @endif
    <form method="POST" action="{{ route('notifications.destroy-read') }}" onsubmit="return confirm('Supprimer toutes les notifications lues ?')">@csrf @method('DELETE') <x-ui.bouton genre="discret" type="submit">Supprimer les lues</x-ui.bouton></form>
@endsection

@section('content')
<x-ui.tableau :liste="$notifications" :actifs="$actifs">
    <x-slot:outils>
        <div class="flex gap-1 rounded-full bg-gray-100 p-1 text-sm dark:bg-white/5">
            @foreach(['' => 'Toutes', 'non_lu' => 'Non lues', 'lu' => 'Lues'] as $code => $libelle)
                <a href="{{ request()->fullUrlWithQuery(['statut' => $code ?: null, 'page' => null]) }}" class="rounded-full px-3 py-1 {{ (string) request('statut') === $code ? 'bg-white font-medium text-gray-900 shadow-sm dark:bg-white/10 dark:text-white' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400' }}">{{ $libelle }}</a>
            @endforeach
        </div>
        <input type="hidden" name="statut" value="{{ request('statut') }}">
        <x-ui.filtres :actifs="$actifs['type'] ? 1 : 0">
            <x-ui.champ label="Ton" nom="type">
                <select id="type" name="type" class="{{ Ui::CHAMP }}"><option value="">Tous</option>@foreach($types as $code => [$libelle])<option value="{{ $code }}" @selected(request('type') === $code)>{{ $libelle }}</option>@endforeach</select>
            </x-ui.champ>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Notification</th>
        <th class="{{ Ui::TH }} hidden sm:table-cell">Reçue</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($notifications as $n)
        @php [$libelle, $couleur, $pastille] = $types[$n->type] ?? $types['info']; @endphp
        <tr class="align-top {{ $n->read ? '' : 'bg-primary-50/40 dark:bg-primary-500/[0.04]' }}">
            <td class="{{ Ui::TD }}">
                <div class="flex items-start gap-3">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $n->read ? 'bg-transparent' : $pastille }}" aria-hidden="true"></span>
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2">
                            @if($n->link)
                                <a href="{{ $n->link }}" data-lire="{{ $n->read ? '' : route('notifications.read', $n) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $n->title }}</a>
                            @else
                                <span class="font-medium text-gray-900 dark:text-white">{{ $n->title }}</span>
                            @endif
                            <x-ui.badge :couleur="$couleur">{{ $libelle }}</x-ui.badge>
                            @unless($n->read)<span class="sr-only">non lue</span>@endunless
                        </p>
                        <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-400">{{ $n->message }}</p>
                        <p class="mt-1 text-xs text-gray-500 sm:hidden">{{ $n->created_at->diffForHumans() }}</p>
                    </div>
                </div>
            </td>
            <td class="{{ Ui::TD }} hidden whitespace-nowrap sm:table-cell" title="{{ $n->created_at->format('d/m/Y H:i') }}">{{ $n->created_at->diffForHumans() }}@if($n->read_at)<p class="text-xs text-gray-500">lue {{ $n->read_at->diffForHumans() }}</p>@endif</td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                @unless($n->read)
                    <form method="POST" action="{{ route('notifications.read', $n) }}" class="inline">@csrf <x-ui.action type="submit" icone="justifier" titre="Marquer comme lue" /></form>
                @endunless
                <form method="POST" action="{{ route('notifications.destroy', $n) }}" class="inline" onsubmit="return confirm('Supprimer cette notification ?')">@csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger /></form>
            </td>
        </tr>
    @endforeach

    <x-slot:vide><x-ui.vide :titre="array_filter($actifs) ? 'Aucune notification ne correspond' : 'Aucune notification'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'Vous serez prévenu ici des nouveautés qui vous concernent.'" /></x-slot:vide>
</x-ui.tableau>
@endsection

@push('scripts')
<script>
    // Ouvrir une notification la marque comme lue
    document.querySelectorAll('a[data-lire]').forEach(lien => lien.addEventListener('click', () => {
        if (! lien.dataset.lire) return;
        fetch(lien.dataset.lire, { method: 'POST', keepalive: true, headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' } }).catch(() => {});
    }));
</script>
@endpush
