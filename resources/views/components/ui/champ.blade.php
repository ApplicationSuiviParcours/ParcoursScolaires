{{-- Champ de formulaire avec son étiquette, son aide et son erreur :
     <x-ui.champ label="Classe" nom="classe_id" requis aide="…"> <select name="classe_id" id="classe_id" class="{{ Ui::CHAMP }}">…</select> </x-ui.champ> --}}
@props(['label', 'nom' => null, 'requis' => false, 'aide' => null])
<div {{ $attributes }}>
    <label @if($nom) for="{{ $nom }}" @endif class="{{ \App\Support\Ui::ETIQUETTE }}">{{ $label }}@if($requis)<span class="text-red-600" aria-hidden="true"> *</span>@endif</label>
    {{ $slot }}
    @if($aide)<p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $aide }}</p>@endif
    @if($nom)
        @error($nom)<p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
    @endif
</div>
