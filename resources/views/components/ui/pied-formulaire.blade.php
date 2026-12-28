{{-- Boutons en bas d'un formulaire, alignés sous les cartes des sections :
     <x-ui.pied-formulaire :annuler="route('…')">Enregistrer</x-ui.pied-formulaire> --}}
@props(['annuler' => null])
<div {{ $attributes->merge(['class' => 'grid grid-cols-1 lg:grid-cols-3 lg:gap-x-8']) }}>
    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end lg:col-span-2 lg:col-start-2">
        @if($annuler)<x-ui.bouton genre="secondaire" :href="$annuler">Annuler</x-ui.bouton>@endif
        <x-ui.bouton type="submit">{{ $slot }}</x-ui.bouton>
    </div>
</div>
