{{-- Logo du site : l'emblème du vrai logo GEST'PARC (roue, chapeau, feuille, anneau), détouré sans le fond, et le nom GEST’PARC --}}
@props(['petit' => false, 'clair' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center ' . ($petit ? 'gap-2.5' : 'gap-3')]) }}>
    <img src="{{ asset('images/logo-gestparc-embleme.png') }}" alt="" width="{{ $petit ? 40 : 48 }}" height="{{ $petit ? 40 : 48 }}"
         class="{{ $petit ? 'h-10 w-10' : 'h-12 w-12' }} {{ $clair ? 'rounded-full bg-[#ffffff] p-0.5' : '' }} shrink-0 object-contain transition duration-500 group-hover:rotate-[-8deg]">
    <span class="font-display {{ $petit ? 'text-lg' : 'text-[1.35rem]' }} font-bold tracking-tight {{ $clair ? 'text-white' : '' }}">GEST’PARC<span class="{{ $clair ? 'text-[#F2BA22]' : 'text-primary-600 dark:text-primary-400' }}">.</span></span>
</span>
