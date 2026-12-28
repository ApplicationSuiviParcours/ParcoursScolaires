{{-- Une information d'une fiche : <x-ui.info libelle="Date de naissance" :valeur="…" /> ou avec un contenu (pastille, lien).
     À placer dans <dl class="grid …"> ou dans x-ui.section (pages de détail). Vide : « — » en gris. --}}
@props(['libelle', 'valeur' => null])
<div {{ $attributes }}>
    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ $libelle }}</dt>
    <dd class="mt-0.5 text-sm font-medium text-gray-900 dark:text-white">
        @if(trim($slot) !== ''){{ $slot }}@elseif(filled($valeur)){{ $valeur }}@else<span class="font-normal text-gray-400">—</span>@endif
    </dd>
</div>
