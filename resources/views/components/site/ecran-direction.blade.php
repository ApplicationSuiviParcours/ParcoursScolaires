{{-- Tableau de bord de la direction dans GEST'PARC (reproduction, données fictives). Dessiné sur 760 px de large, mis à l'échelle par data-echelle. --}}
@php
    $menu = [['ecole', __('Tableau de bord')], ['eleves', __('Élèves')], ['utilisateurs', __('Enseignants')], ['horloge', __('Organisation scolaire')], ['absences', __('Vie scolaire')], ['notes', __('Notes et résultats')], ['finances', __('Finances')], ['message', __('Communication')]];
    $presences = [['Lun', 96], ['Mar', 94], ['Mer', 97], ['Jeu', 92], ['Ven', 95], ['Sam', 98]];
    $inscrits = [['AK', 'Aïcha Koumba', '6e B'], ['JM', 'Junior Massamba', 'CM1 A'], ['GN', 'Grâce Nkounkou', '2nde C']];
@endphp
<div class="flex h-[470px] bg-gray-100 text-[11px] text-gray-900 dark:bg-[#0a0d12] dark:text-gray-100">
    <div class="flex w-[172px] flex-shrink-0 flex-col gap-0.5 bg-white p-3 dark:bg-[#0d1117]">
        <div class="mb-3 flex items-center gap-2">
            <span class="flex h-7 w-7 items-center justify-center rounded-md bg-primary-600 text-[9px] font-bold text-white">LP</span>
            <span class="leading-tight"><span class="block font-semibold">{{ __('Lycée Les Palmiers') }}</span><span class="block text-[9px] text-gray-500">GEST’PARC</span></span>
        </div>
        @foreach ($menu as $i => [$icone, $libelle])
            <span class="flex items-center gap-2 rounded-md px-2 py-1.5 {{ $i === 0 ? 'bg-primary-50 font-semibold text-primary-700 dark:bg-primary-500/15 dark:text-primary-200' : 'text-gray-600 dark:text-gray-400' }}"><x-site.icone :nom="$icone" class="h-3.5 w-3.5" />{{ $libelle }}</span>
        @endforeach
    </div>
    <div class="flex min-w-0 flex-1 flex-col gap-3 p-4">
        <div class="flex items-end justify-between">
            <div>
                <p class="font-display text-[17px] font-semibold">{{ __('Tableau de bord') }}</p>
                <p class="text-gray-500 dark:text-gray-400">{{ __('Année scolaire 2025-2026') }}</p>
            </div>
            <span class="rounded-md bg-primary-600 px-2.5 py-1.5 font-semibold text-white">+ {{ __('Nouvelle inscription') }}</span>
        </div>
        <div class="grid grid-cols-4 gap-2.5">
            <div class="rounded-lg bg-gradient-to-br from-primary-500 to-primary-700 p-3 text-white">
                <p class="text-white/80">{{ __('Élèves inscrits') }}</p><p class="mt-1.5 font-display text-[22px] font-semibold leading-none">412</p><p class="mt-1.5 text-[9px] text-white/75">{{ __('18 classes') }}</p>
            </div>
            <div class="rounded-lg bg-white p-3 dark:bg-[#0d1117]">
                <p class="text-gray-500 dark:text-gray-400">{{ __('Frais encaissés') }}</p><p class="mt-1.5 font-display text-[16px] font-semibold leading-tight">8 450 000 <span class="text-[10px]">FCFA</span></p><p class="mt-1 text-[9px] text-emerald-600">{{ __('76 % du prévu') }}</p>
            </div>
            <div class="rounded-lg bg-white p-3 dark:bg-[#0d1117]">
                <p class="text-gray-500 dark:text-gray-400">{{ __('Absences ce mois') }}</p><p class="mt-1.5 font-display text-[22px] font-semibold leading-none">37</p><p class="mt-1.5 text-[9px] text-amber-600">{{ __('9 à justifier') }}</p>
            </div>
            <div class="rounded-lg bg-white p-3 dark:bg-[#0d1117]">
                <p class="text-gray-500 dark:text-gray-400">{{ __('Moyenne générale') }}</p><p class="mt-1.5 font-display text-[22px] font-semibold leading-none">12,84</p><p class="mt-1.5 text-[9px] text-gray-500">/ 20</p>
            </div>
        </div>
        <div class="grid min-h-0 flex-1 grid-cols-5 gap-2.5">
            <div class="col-span-3 flex flex-col rounded-lg bg-white p-3 dark:bg-[#0d1117]">
                <p class="font-semibold">{{ __('Présences de la semaine') }}</p>
                <div class="mt-3 flex flex-1 items-end gap-3">
                    @foreach ($presences as [$jour, $taux])
                        <div class="flex flex-1 flex-col items-center gap-1">
                            <span class="text-[9px] text-gray-500">{{ $taux }} %</span>
                            <span class="block w-full rounded-t-md bg-primary-400/80" style="height: {{ ($taux - 80) * 7 }}px"></span>
                            <span class="text-[9px] text-gray-500">{{ $jour }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="col-span-2 rounded-lg bg-white p-3 dark:bg-[#0d1117]">
                <p class="font-semibold">{{ __('Inscriptions récentes') }}</p>
                <ul class="mt-2.5 space-y-2.5">
                    @foreach ($inscrits as [$ini, $nom, $classe])
                        <li class="flex items-center gap-2">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-primary-50 text-[8px] font-bold text-primary-700 dark:bg-primary-500/15 dark:text-primary-200">{{ $ini }}</span>
                            <span class="leading-tight"><span class="block font-medium">{{ $nom }}</span><span class="block text-[9px] text-gray-500">{{ $classe }}</span></span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
