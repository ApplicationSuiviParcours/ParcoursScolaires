@extends('layouts.app')

@php
    $jours = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];
    $parJour = $emplois->groupBy(fn ($e) => (int) $e->jour);
    // Le samedi et le dimanche n'apparaissent que s'il y a cours
    $jours = array_filter($jours, fn ($n) => $n <= 5 || isset($parJour[$n]), ARRAY_FILTER_USE_KEY);
    $heures = $emplois->sum(fn ($e) => $e->heure_debut && $e->heure_fin
        ? \Illuminate\Support\Carbon::parse($e->heure_debut)->diffInMinutes(\Illuminate\Support\Carbon::parse($e->heure_fin)) / 60 : 0);
@endphp

@section('title', 'Mon emploi du temps')
@section('sous-titre', $emplois->isEmpty() ? 'Votre semaine type.' : $emplois->count() . ' cours par semaine · ' . rtrim(rtrim(number_format($heures, 1, ',', ''), '0'), ',') . ' h · ' . $emplois->pluck('classe_id')->unique()->count() . ' classe(s)')
@section('actions')
    @if($emplois->isNotEmpty())<x-ui.bouton :href="route('enseignant.appel.create')">Faire l'appel</x-ui.bouton>@endif
@endsection

@section('content')
@if($emplois->isEmpty())
    <x-ui.carte><x-ui.vide titre="Aucun emploi du temps" texte="L'administration n'a pas encore placé vos cours dans l'emploi du temps de l'année en cours." /></x-ui.carte>
@else
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 {{ [5 => 'lg:grid-cols-5', 6 => 'lg:grid-cols-6', 7 => 'lg:grid-cols-7'][count($jours)] }}">
    @foreach($jours as $numero => $jour)
        @php $aujourdhui = now()->dayOfWeekIso === $numero; @endphp
        <section class="{{ \App\Support\Ui::CARTE }} overflow-hidden {{ $aujourdhui ? 'ring-2 ring-primary-500' : '' }}" aria-label="{{ $jour }}">
            <h2 class="flex items-center justify-between border-b border-gray-100 px-4 py-3 text-sm font-semibold text-gray-900 dark:border-white/10 dark:text-white">
                {{ $jour }}
                @if($aujourdhui)<x-ui.badge couleur="primaire">Aujourd'hui</x-ui.badge>@endif
            </h2>
            @forelse(($parJour[$numero] ?? collect())->sortBy('heure_debut') as $emploi)
                <div class="border-b border-gray-100 px-4 py-3 last:border-0 dark:border-white/5">
                    <p class="text-xs font-medium tabular-nums text-primary-700 dark:text-primary-300">{{ mb_substr($emploi->heure_debut ?? '', 0, 5) }} – {{ mb_substr($emploi->heure_fin ?? '', 0, 5) }}</p>
                    <p class="mt-0.5 font-medium text-gray-900 dark:text-white">{{ $emploi->matiere?->nom ?? 'Matière' }}</p>
                    <p class="text-xs text-gray-500">{{ $emploi->classe?->nom }}{{ $emploi->salle ? ' · salle ' . $emploi->salle : '' }}</p>
                </div>
            @empty
                <p class="px-4 py-6 text-center text-sm text-gray-400">Pas de cours</p>
            @endforelse
        </section>
    @endforeach
</div>
@endif
@endsection
