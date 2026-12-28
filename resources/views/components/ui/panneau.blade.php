{{-- Contenu d'un onglet de <x-ui.onglets> ; « premier » pour celui affiché par défaut. --}}
@props(['nom', 'premier' => false])
<div x-show="onglet === @js($nom)" role="tabpanel" @unless($premier) x-cloak @endunless {{ $attributes }}>
    {{ $slot }}
</div>
