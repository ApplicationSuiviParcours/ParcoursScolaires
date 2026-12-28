{{--
    Liste déroulante avec recherche, pour choisir parmi beaucoup d'éléments (élèves, parents…).
    <x-ui.choix nom="eleve_id" :options="[id => libellé]" :valeur="old('eleve_id')" requis texte="Chercher un élève…" />
    Se lie à Alpine avec x-model (x-modelable sur la valeur choisie).
--}}
@props(['nom', 'options' => [], 'valeur' => null, 'requis' => false, 'texte' => 'Chercher…', 'id' => null])
@php
    $id ??= $nom;
    $liste = collect($options)->map(fn ($libelle, $cle) => ['v' => (string) $cle, 'l' => (string) $libelle])->values();
@endphp
<div {{ $attributes->merge(['class' => 'relative']) }}
     x-data="{
        ouvert: false, q: '', actif: 0, choix: @js((string) $valeur),
        options: @js($liste),
        get libelle() { return (this.options.find(o => o.v === this.choix) || {}).l || '' },
        get trouves() { const q = this.q.toLowerCase().trim(); return this.options.filter(o => ! q || o.l.toLowerCase().includes(q)).slice(0, 60) },
        choisir(o) { this.choix = o.v; this.ouvert = false; this.q = ''; this.$refs.saisie.blur() },
     }"
     x-modelable="choix"
     @click.outside="ouvert = false; q = ''" @keydown.escape="ouvert = false; q = ''">
    <input type="hidden" name="{{ $nom }}" :value="choix">
    <input id="{{ $id }}" x-ref="saisie" type="text" role="combobox" autocomplete="off" aria-autocomplete="list" :aria-expanded="ouvert" aria-controls="{{ $id }}-liste"
           :value="ouvert ? q : libelle" :placeholder="libelle || @js($texte)" @if($requis) required @endif
           @focus="ouvert = true; q = ''; actif = 0" @input="q = $event.target.value; ouvert = true; actif = 0"
           @keydown.down.prevent="ouvert = true; actif = Math.min(actif + 1, trouves.length - 1)" @keydown.up.prevent="actif = Math.max(actif - 1, 0)"
           @keydown.enter.prevent="trouves[actif] && choisir(trouves[actif])"
           class="{{ \App\Support\Ui::CHAMP }} pr-9">
    <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 15L12 18.75 15.75 15m-7.5-6L12 5.25 15.75 9"/></svg>
    <ul id="{{ $id }}-liste" role="listbox" x-show="ouvert" x-cloak x-transition.opacity.duration.100ms
        class="absolute z-30 mt-1 max-h-64 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white py-1 text-sm shadow-lg dark:border-white/10 dark:bg-gray-900">
        <template x-for="(o, i) in trouves" :key="o.v">
            <li role="option" :aria-selected="o.v === choix" @mousedown.prevent="choisir(o)" @mouseenter="actif = i"
                :class="i === actif ? 'bg-primary-50 text-primary-700 dark:bg-primary-500/10 dark:text-primary-300' : 'text-gray-700 dark:text-gray-300'"
                class="flex cursor-pointer items-center justify-between gap-2 px-3 py-2">
                <span x-text="o.l"></span>
                <svg x-show="o.v === choix" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
            </li>
        </template>
        <li x-show="! trouves.length" class="px-3 py-2 text-gray-500">Aucun résultat</li>
    </ul>
</div>
