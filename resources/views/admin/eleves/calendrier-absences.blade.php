@extends('layouts.app')

@php
    use Illuminate\Support\Carbon;
    $debut = Carbon::createFromDate($annee, $mois, 1)->startOfDay();
    $avant = $debut->copy()->subMonth();
    $apres = $debut->copy()->addMonth();
    $decalage = $debut->dayOfWeekIso - 1;
    $parJour = $absences->groupBy(fn ($a) => Carbon::parse($a->date_absence)->format('Y-m-d'));
    $lien = fn (Carbon $d) => route('admin.eleves.calendrier-absences', ['eleve' => $eleve->id, 'mois' => $d->month, 'annee' => $d->year]);
    $nonJustifiees = $absences->where('justifiee', false)->count();
@endphp

@section('title', 'Calendrier des absences')
@section('sous-titre', $eleve->prenom . ' ' . $eleve->nom . ' · ' . ucfirst($debut->translatedFormat('F Y')))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.absences.byEleve', $eleve)">Liste des absences</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.eleves.show', $eleve)">Fiche de l'élève</x-ui.bouton>
@endsection

@section('content')
<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <div class="{{ \App\Support\Ui::CARTE }} overflow-hidden xl:col-span-2">
        <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-3 dark:border-white/10">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ ucfirst($debut->translatedFormat('F Y')) }}</h2>
            <div class="flex items-center gap-1">
                <a href="{{ $lien($avant) }}" class="rounded-full p-2 text-gray-500 hover:bg-gray-100 dark:hover:bg-white/5" title="Mois précédent"><span class="sr-only">Mois précédent</span><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg></a>
                <x-ui.bouton genre="discret" taille="petit" :href="$lien(now())">Ce mois</x-ui.bouton>
                <a href="{{ $lien($apres) }}" class="rounded-full p-2 text-gray-500 hover:bg-gray-100 dark:hover:bg-white/5" title="Mois suivant"><span class="sr-only">Mois suivant</span><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg></a>
            </div>
        </div>
        <div class="grid grid-cols-7 border-b border-gray-100 bg-gray-50/80 text-center text-xs font-medium uppercase tracking-wide text-gray-500 dark:border-white/10 dark:bg-white/[0.03]">
            @foreach(['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $j)<div class="py-2">{{ $j }}</div>@endforeach
        </div>
        <div class="grid grid-cols-7">
            @for($i = 0; $i < $decalage; $i++)<div class="min-h-[5.5rem] border-b border-r border-gray-100 bg-gray-50/40 dark:border-white/5 dark:bg-white/[0.01]"></div>@endfor
            @for($jour = 1; $jour <= $debut->daysInMonth; $jour++)
                @php $date = $debut->copy()->day($jour); $abs = $parJour[$date->format('Y-m-d')] ?? collect(); @endphp
                <div class="min-h-[5.5rem] border-b border-r border-gray-100 p-1.5 dark:border-white/5 {{ $date->isWeekend() ? 'bg-gray-50/40 dark:bg-white/[0.01]' : '' }}">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-medium {{ $date->isToday() ? 'bg-primary-600 text-white' : 'text-gray-700 dark:text-gray-300' }}">{{ $jour }}</span>
                    @foreach($abs->take(2) as $a)
                        <a href="{{ route('admin.absences.edit', $a) }}" title="{{ $a->matiere?->nom ?? 'Matière non précisée' }}{{ $a->justifiee ? ' · justifiée' : ' · à justifier' }}"
                           class="mt-1 block truncate rounded px-1.5 py-0.5 text-[11px] font-medium {{ $a->justifiee ? 'bg-green-50 text-green-700 ring-1 ring-inset ring-green-600/20 dark:bg-green-500/10 dark:text-green-400' : 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300' }}">{{ $a->matiere?->nom ?? 'Absence' }}</a>
                    @endforeach
                    @if($abs->count() > 2)<span class="mt-0.5 block text-[11px] text-gray-500">+{{ $abs->count() - 2 }}</span>@endif
                </div>
            @endfor
        </div>
        <div class="flex flex-wrap gap-4 px-4 py-3 text-xs text-gray-500">
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-green-500"></span> Justifiée</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-amber-500"></span> À justifier</span>
        </div>
    </div>

    <x-ui.carte :titre="$absences->count() . ' absence(s) ce mois'" :sous-titre="$nonJustifiees ? $nonJustifiees . ' à justifier' : null">
        <ul class="divide-y divide-gray-100 dark:divide-white/10">
            @forelse($absences->sortByDesc('date_absence') as $absence)
                <li class="flex items-start justify-between gap-3 py-3 text-sm first:pt-0 last:pb-0">
                    <a href="{{ route('admin.absences.edit', $absence) }}" class="min-w-0 hover:text-primary-700">
                        <span class="block font-medium text-gray-900 dark:text-white">{{ $absence->matiere?->nom ?? 'Matière non précisée' }}</span>
                        <span class="block text-xs text-gray-500">{{ Carbon::parse($absence->date_absence)->translatedFormat('l d F') }}@if($absence->heure_debut) · {{ Carbon::parse($absence->heure_debut)->format('H:i') }}@if($absence->heure_fin)–{{ Carbon::parse($absence->heure_fin)->format('H:i') }}@endif @endif</span>
                        @if($absence->motif)<span class="mt-0.5 block text-xs text-gray-500">Motif : {{ $absence->motif }}</span>@endif
                    </a>
                    @if($absence->justifiee)<x-ui.badge couleur="vert">Justifiée</x-ui.badge>@else<x-ui.badge couleur="orange">À justifier</x-ui.badge>@endif
                </li>
            @empty
                <li class="text-sm text-gray-500">Aucune absence enregistrée ce mois-ci.</li>
            @endforelse
        </ul>
    </x-ui.carte>
</div>
@endsection
