{{-- Logo du site : le vrai logo de GEST'PARC (celui de l'application) et le nom GEST’PARC --}}
@props(['petit' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center ' . ($petit ? 'gap-2' : 'gap-2.5')]) }}>
    <img src="{{ asset('images/logo-gestparc.png') }}" alt="" width="{{ $petit ? 32 : 40 }}" height="{{ $petit ? 32 : 40 }}"
         class="{{ $petit ? 'h-8 w-8' : 'h-10 w-10' }} shrink-0 rounded-[22%] object-cover transition duration-500 group-hover:rotate-[-6deg] group-hover:scale-105">
    <span class="font-display {{ $petit ? 'text-base' : 'text-xl' }} font-bold tracking-tight">GEST’PARC<span class="text-primary-600 dark:text-primary-400">.</span></span>
</span>
