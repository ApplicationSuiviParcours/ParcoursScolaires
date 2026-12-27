{{-- Logo du site : emblème carré (chapeau de diplômé) et nom GEST’PARC avec la vraie apostrophe --}}
@props(['petit' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center ' . ($petit ? 'gap-2' : 'gap-2.5')]) }}>
    <span aria-hidden="true" class="{{ $petit ? 'h-7 w-7' : 'h-8 w-8' }} grid shrink-0 place-items-center bg-gray-950 text-white transition duration-500 group-hover:bg-primary-600 dark:bg-white dark:text-gray-950 dark:group-hover:bg-primary-300">
        <svg class="{{ $petit ? 'h-[18px] w-[18px]' : 'h-[22px] w-[22px]' }}" viewBox="0 0 24 24" fill="currentColor"><path d="M12 3 1.5 8.25 12 13.5l8.25-4.13v6.13h1.5V8.25L12 3Z"/><path d="M5.25 11.63v3.62c0 1.86 3.02 3.75 6.75 3.75s6.75-1.89 6.75-3.75v-3.62L12 15l-6.75-3.37Z"/></svg>
    </span>
    <span class="font-display {{ $petit ? 'text-base' : 'text-xl' }} font-bold tracking-tight">GEST’PARC<span class="text-primary-600 dark:text-primary-400">.</span></span>
</span>
