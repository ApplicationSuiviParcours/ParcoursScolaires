{{-- Choix du thème : clair, sombre ou comme l'appareil. $carre : coins carrés (site de présentation) --}}
{{-- $bas : bouton avec texte en bas de page, la liste s'ouvre vers le haut --}}
@php($carre = $carre ?? false)
@php($bas = $bas ?? false)
<div class="relative" x-data="{
        open: false,
        choix: localStorage.getItem('color-theme') || 'auto',
        appliquer(valeur) {
            this.choix = valeur;
            if (valeur === 'auto') { localStorage.removeItem('color-theme'); } else { localStorage.setItem('color-theme', valeur); }
            const sombre = valeur === 'dark' || (valeur === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', sombre);
            this.open = false;
        }
    }" @keydown.escape.window="open = false">
    <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true" title="Apparence"
            class="{{ $carre ? '' : 'rounded-full' }} {{ $bas ? 'inline-flex items-center gap-2 px-3 py-2 text-sm font-medium' : 'p-2' }} border border-gray-200 text-gray-500 hover:bg-gray-100 dark:border-white/10 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-gray-200">
        <span class="{{ $bas ? '' : 'sr-only' }} {{ $bas ? 'order-last' : '' }}">Apparence</span>
        <svg class="h-5 w-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
        <svg class="hidden h-5 w-5 dark:block" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
    </button>
    <div x-show="open" x-cloak @click.outside="open = false" role="menu"
         class="absolute {{ $bas ? 'bottom-full left-0 mb-2' : 'right-0 mt-2' }} z-50 w-44 overflow-hidden {{ $carre ? '' : 'rounded-xl' }} border border-gray-200 bg-white py-1 shadow-lg dark:border-white/10 dark:bg-[#1b212b]">
        @foreach(['light' => 'Clair', 'dark' => 'Sombre', 'auto' => 'Comme l\'appareil'] as $valeur => $libelle)
            <button type="button" role="menuitemradio" :aria-checked="(choix === @js($valeur)).toString()" @click="appliquer(@js($valeur))"
                    class="flex w-full items-center justify-between px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-white/5">
                {{ $libelle }}
                <svg x-show="choix === @js($valeur)" class="h-4 w-4 text-primary-600 dark:text-primary-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </button>
        @endforeach
    </div>
</div>
