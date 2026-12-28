{{-- Champ de recherche d'une barre d'outils : <x-ui.recherche nom="search" texte="Nom, matricule…" /> --}}
@props(['nom' => 'search', 'texte' => 'Rechercher…'])
<div {{ $attributes->merge(['class' => 'relative w-full sm:max-w-xs']) }}>
    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
    <label for="recherche-{{ $nom }}" class="sr-only">{{ $texte }}</label>
    <input id="recherche-{{ $nom }}" type="search" name="{{ $nom }}" value="{{ request($nom) }}" placeholder="{{ $texte }}" class="{{ \App\Support\Ui::CHAMP }} pl-9">
</div>
