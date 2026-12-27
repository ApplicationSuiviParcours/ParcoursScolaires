{{-- Chiffres d'une page des finances : ['Libellé' => valeur, …] ; le premier est mis en avant --}}
<div class="grid grid-cols-2 gap-3 sm:gap-4" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr));">
    @foreach($chiffres as $libelle => $valeur)
        <x-ui.stat :accent="$loop->first" :libelle="$libelle" :valeur="$valeur"
                   :ton="$libelle === 'En retard' && ! str_starts_with((string) $valeur, '0') ? 'alerte' : null"
                   :aide="$libelle === 'En retard' && ! str_starts_with((string) $valeur, '0') ? 'Dates limites dépassées' : null" />
    @endforeach
</div>
