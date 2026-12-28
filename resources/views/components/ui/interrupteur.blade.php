{{-- Interrupteur oui / non (envoie 1 ou 0) : <x-ui.interrupteur nom="statut" :valeur="true" label="Élève actif" aide="…" />
     x-model possible via l'attribut « modele » pour afficher d'autres champs selon l'état. --}}
@props(['nom', 'valeur' => false, 'label', 'aide' => null, 'modele' => null])
@php $coche = (bool) old($nom, $valeur); @endphp
<div {{ $attributes->merge(['class' => 'flex items-start gap-3']) }} x-data="{ actif: @js($coche) }" @if($modele) x-modelable="actif" x-model="{{ $modele }}" @endif>
    <input type="hidden" name="{{ $nom }}" :value="actif ? 1 : 0" value="{{ $coche ? 1 : 0 }}">
    <button type="button" role="switch" id="{{ $nom }}" :aria-checked="actif.toString()" aria-checked="{{ $coche ? 'true' : 'false' }}" @click="actif = !actif"
            :class="actif ? 'bg-primary-600 dark:bg-primary-500' : 'bg-gray-200 dark:bg-white/10'"
            class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900 {{ $coche ? 'bg-primary-600' : 'bg-gray-200' }}">
        <span :class="actif ? 'translate-x-5' : 'translate-x-0'" class="pointer-events-none inline-block h-5 w-5 rounded-full bg-white shadow ring-0 transition {{ $coche ? 'translate-x-5' : 'translate-x-0' }}"></span>
    </button>
    <label for="{{ $nom }}" class="cursor-pointer select-none">
        <span class="block text-sm font-medium text-gray-900 dark:text-white">{{ $label }}</span>
        @if($aide)<span class="block text-xs text-gray-500 dark:text-gray-400">{{ $aide }}</span>@endif
    </label>
</div>
