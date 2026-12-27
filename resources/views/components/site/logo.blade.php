{{-- Logo du site : l'emblème du vrai logo GEST'PARC (roue, chapeau, feuille, anneau), détouré sans le fond, et le nom GEST’PARC --}}
@props(['petit' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center ' . ($petit ? 'gap-2' : 'gap-2.5')]) }}>
    <img src="{{ asset('images/logo-gestparc-embleme.png') }}" alt="" width="{{ $petit ? 32 : 40 }}" height="{{ $petit ? 32 : 40 }}"
         class="{{ $petit ? 'h-8 w-8' : 'h-10 w-10' }} shrink-0 object-contain transition duration-500 group-hover:rotate-[-8deg]">
    <span class="font-display {{ $petit ? 'text-base' : 'text-xl' }} font-bold tracking-tight">GEST’PARC<span class="text-primary-600 dark:text-primary-400">.</span></span>
</span>
