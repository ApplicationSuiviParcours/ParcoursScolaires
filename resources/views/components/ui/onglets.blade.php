{{-- Onglets qui rangent un tableau de bord par thème ; le dernier onglet ouvert est retenu.
     <x-ui.onglets cle="tb-admin" :onglets="['jour' => 'Aujourd\'hui', 'finances' => ['Finances', 3]]">
         <x-ui.panneau nom="jour" premier>…</x-ui.panneau>
         <x-ui.panneau nom="finances">…</x-ui.panneau>
     </x-ui.onglets>
     Une valeur en tableau [libellé, nombre] affiche une pastille. --}}
@props(['onglets' => [], 'cle'])
@php $premier = array_key_first($onglets); @endphp
<div x-data="{ onglet: (() => { const v = localStorage.getItem(@js('onglet-' . $cle)); return @js(array_keys($onglets)).includes(v) ? v : @js($premier); })() }"
     x-init="$watch('onglet', v => localStorage.setItem(@js('onglet-' . $cle), v))" {{ $attributes }}>
    <div class="mb-4 flex gap-1 overflow-x-auto border-b border-gray-200 dark:border-white/10" role="tablist">
        @foreach($onglets as $nom => $onglet)
            @php [$libelle, $nombre] = is_array($onglet) ? $onglet + [1 => null] : [$onglet, null]; @endphp
            <button type="button" role="tab" @click="onglet = @js($nom)" :aria-selected="onglet === @js($nom)"
                    :class="onglet === @js($nom) ? 'border-primary-600 text-primary-700 dark:border-primary-400 dark:text-primary-300' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="-mb-px flex items-center gap-2 whitespace-nowrap border-b-2 px-3 py-2.5 text-sm font-medium">
                {{ $libelle }}
                @if($nombre)<span class="rounded-full bg-amber-100 px-1.5 text-xs font-semibold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">{{ $nombre }}</span>@endif
            </button>
        @endforeach
    </div>
    {{ $slot }}
</div>
