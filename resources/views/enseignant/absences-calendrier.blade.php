@extends('layouts.app')

@php
    use App\Support\Ui;
    $precedent = $debut->copy()->subMonth();
    $suivant = $debut->copy()->addMonth();
    $premierJour = $debut->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
    $dernierJour = $debut->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
    $jourChoisi = $jour && isset($absences[$jour]) ? $jour : $absences->keys()->sortDesc()->first();
    $heure = fn ($h) => $h ? \Illuminate\Support\Carbon::parse($h)->format('H\hi') : '';
    $lien = fn ($d, $extra = []) => route('enseignant.absences.calendrier', ['mois' => $d->month, 'annee' => $d->year] + $extra);
@endphp

@section('title', 'Calendrier des absences')
@section('sous-titre', ucfirst($debut->translatedFormat('F Y')) . ' · ' . $absences->flatten()->count() . ' absence(s)')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('enseignant.absences.index')">Liste des absences</x-ui.bouton>
@endsection

@section('content')
<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <x-ui.carte class="xl:col-span-2" serre>
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-3 dark:border-white/10">
            <a href="{{ $lien($precedent) }}" class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-sm text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10">‹ {{ ucfirst($precedent->translatedFormat('F')) }}</a>
            <p class="font-medium text-gray-900 dark:text-white">{{ ucfirst($debut->translatedFormat('F Y')) }}</p>
            <a href="{{ $lien($suivant) }}" class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-sm text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10">{{ ucfirst($suivant->translatedFormat('F')) }} ›</a>
        </div>
        <div class="grid grid-cols-7 border-b border-gray-100 text-center text-xs font-medium uppercase tracking-wide text-gray-500 dark:border-white/10">
            @foreach(['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $j)<div class="py-2">{{ $j }}</div>@endforeach
        </div>
        <div class="grid grid-cols-7">
            @for($d = $premierJour->copy(); $d <= $dernierJour; $d->addDay())
                @php
                    $cle = $d->format('Y-m-d');
                    $duJour = $absences[$cle] ?? collect();
                    $horsMois = $d->month !== $debut->month;
                    $nonJ = $duJour->where('justifiee', false)->count();
                @endphp
                <a @if($duJour->isNotEmpty()) href="{{ $lien($debut, ['jour' => $cle]) }}" @endif
                   class="min-h-[4.5rem] border-b border-r border-gray-100 p-2 text-left dark:border-white/5 {{ $horsMois ? 'bg-gray-50/60 text-gray-300 dark:bg-white/[0.02] dark:text-gray-600' : 'text-gray-700 dark:text-gray-300' }} {{ $duJour->isNotEmpty() ? 'hover:bg-primary-50 dark:hover:bg-primary-500/10' : '' }} {{ $cle === $jourChoisi ? 'bg-primary-50 ring-2 ring-inset ring-primary-500 dark:bg-primary-500/10' : '' }}">
                    <span class="text-sm {{ $d->isToday() ? 'inline-flex h-6 w-6 items-center justify-center rounded-full bg-primary-600 font-semibold text-white' : '' }}">{{ $d->day }}</span>
                    @if($duJour->isNotEmpty())
                        <span class="mt-1 block text-xs font-medium {{ $nonJ ? 'text-amber-700 dark:text-amber-400' : 'text-green-700 dark:text-green-400' }}">{{ $duJour->count() }} abs.</span>
                    @endif
                </a>
            @endfor
        </div>
    </x-ui.carte>

    <x-ui.carte :titre="$jourChoisi ? ucfirst(\Illuminate\Support\Carbon::parse($jourChoisi)->translatedFormat('l d F')) : 'Le détail du jour'" serre>
        @if(! $jourChoisi)
            <x-ui.vide titre="Aucune absence ce mois-ci" />
        @else
            <ul class="{{ Ui::LIGNES }}">
                @foreach($absences[$jourChoisi] as $absence)
                    <li class="flex items-center gap-3 px-5 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $absence->eleve?->nom }} {{ $absence->eleve?->prenom }}</p>
                            <p class="text-xs text-gray-500">{{ $heure($absence->heure_debut) }}@if($absence->heure_fin) – {{ $heure($absence->heure_fin) }}@endif · {{ $absence->matiere?->nom }}</p>
                        </div>
                        @if($absence->justifiee)<x-ui.badge couleur="vert">Justifiée</x-ui.badge>@else<x-ui.badge couleur="orange">Non justifiée</x-ui.badge>@endif
                        <x-ui.action :href="route('enseignant.absences.edit', $absence->id)" icone="modifier" titre="Modifier" />
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.carte>
</div>
@endsection
