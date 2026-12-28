@extends('layouts.app')

@php
    $total = collect($results)->sum(fn ($liste) => count($liste));
    $groupes = [
        'eleves' => ['Élèves', fn ($e) => [route('admin.eleves.show', $e), $e->nom . ' ' . $e->prenom, collect([$e->matricule, $e->inscriptions->first()?->classe?->nom])->filter()->implode(' · ')]],
        'enseignants' => ['Enseignants', fn ($e) => [route('admin.enseignants.show', $e), $e->nom . ' ' . $e->prenom, collect([$e->specialite, $e->matricule])->filter()->implode(' · ')]],
        'classes' => ['Classes', fn ($c) => [route('admin.classes.show', $c), $c->nom, collect([$c->anneeScolaire?->nom, $c->inscriptions_count . ' élève(s)'])->filter()->implode(' · ')]],
    ];
@endphp

@section('title', 'Recherche')
@section('sous-titre', $query ? $total . ' résultat(s) pour « ' . $query . ' »' : 'Cherchez un élève, un enseignant ou une classe.')

@section('content')
<form method="GET" action="{{ route('search') }}" class="mb-6 max-w-xl">
    <x-ui.recherche nom="q" texte="Nom, prénom, matricule ou classe…" class="!max-w-none" />
</form>

@if(! $query || mb_strlen($query) < 2)
    <div class="{{ \App\Support\Ui::CARTE }}"><x-ui.vide titre="Tapez au moins 2 lettres" texte="La recherche porte sur les élèves, les enseignants et les classes." /></div>
@elseif(! $total)
    <div class="{{ \App\Support\Ui::CARTE }}"><x-ui.vide titre="Aucun résultat" :texte="'Rien ne correspond à « ' . $query . ' ». Vérifiez l\'orthographe ou essayez le matricule.'" /></div>
@else
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @foreach($groupes as $cle => [$titre, $ligne])
            @continue(! count($results[$cle]))
            <x-ui.carte :titre="$titre . ' (' . count($results[$cle]) . ')'" serre>
                <ul class="{{ \App\Support\Ui::LIGNES }}">
                    @foreach($results[$cle] as $item)
                        @php [$lien, $nom, $detail] = $ligne($item); @endphp
                        <li>
                            <a href="{{ $lien }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-gray-50 dark:hover:bg-white/[0.03]">
                                <span class="min-w-0">
                                    <span class="block truncate font-medium text-gray-900 dark:text-white">{{ $nom }}</span>
                                    @if($detail)<span class="block truncate text-xs text-gray-500">{{ $detail }}</span>@endif
                                </span>
                                <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-ui.carte>
        @endforeach
    </div>
@endif
@endsection
