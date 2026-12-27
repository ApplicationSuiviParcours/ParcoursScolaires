{{-- Accueil du parent dans l'application mobile GEST'PARC (reproduction, données fictives) --}}
@php
    $enfants = [
        ['Awa Mbemba', '3e A', 'A', '14,25', '2', '18'],
        ['Noé Mbemba', 'CM2', 'N', '15,10', '0', '12'],
    ];
@endphp
<div class="text-[#0F172A] dark:text-[#F8FAFC]">
    <div class="relative overflow-hidden bg-gradient-to-br from-[#4F46E5] to-[#7471C9] px-4 pb-5 pt-9 text-white">
        <span aria-hidden="true" class="absolute -right-6 -top-6 h-28 w-28 rounded-full bg-white/5"></span>
        <div class="relative flex items-center justify-between">
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/20"><x-site.icone nom="menu" class="h-4 w-4" /></span>
            <div class="flex items-center gap-1.5">
                <span class="relative flex h-8 w-8 items-center justify-center rounded-full bg-white/20"><x-site.icone nom="cloche" class="h-4 w-4" /><span class="absolute -right-0.5 -top-0.5 flex h-3.5 min-w-3.5 items-center justify-center rounded-full border border-[#4F46E5] bg-red-500 px-0.5 text-[7px] font-bold">3</span></span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-white/50 bg-white/20 text-[11px] font-bold">PM</span>
            </div>
        </div>
        <span class="relative mt-6 inline-flex items-center gap-1 rounded-full bg-white/20 px-2.5 py-1 text-[8px] font-bold tracking-wider"><x-site.icone nom="verifie" class="h-3 w-3" />ESPACE PARENTAL</span>
        <p class="relative mt-2.5 text-[22px] font-bold leading-none tracking-tight">{{ __('Bonjour, Paul') }} 👋</p>
        <p class="relative mt-1.5 text-[11px] text-white/80">{{ __('Suivez le parcours de vos enfants.') }}</p>
    </div>

    <div class="space-y-4 px-4 pb-6 pt-4">
        <div>
            <p class="text-[7.5px] font-bold tracking-widest text-[#6366F1]/70">RÉSUMÉ DU COMPTE</p>
            <p class="text-[15px] font-bold tracking-tight">{{ __('Aperçu Global') }}</p>
        </div>
        <div class="grid grid-cols-2 gap-2.5">
            @foreach ([['utilisateurs', 'ENFANTS', '2', '#10B981'], ['notes', 'NOTES', '30', '#F59E0B']] as [$icone, $libelle, $valeur, $couleur])
                <div class="rounded-[18px] bg-white p-3 shadow-[0_10px_22px_-16px_rgb(15_23_42/.3)] dark:bg-[#1E293B]">
                    <span class="flex h-7 w-7 items-center justify-center rounded-[10px]" style="background: {{ $couleur }}1f; color: {{ $couleur }}"><x-site.icone :nom="$icone" class="h-4 w-4" /></span>
                    <p class="mt-2 text-[20px] font-bold leading-none" style="color: {{ $couleur }}">{{ $valeur }}</p>
                    <p class="mt-1 text-[7.5px] font-bold text-gray-400">{{ $libelle }}</p>
                </div>
            @endforeach
        </div>

        <div>
            <p class="text-[7.5px] font-bold tracking-widest text-[#6366F1]/70">SUIVI PERSONNALISÉ</p>
            <p class="text-[15px] font-bold tracking-tight">{{ __('Mes Enfants') }}</p>
        </div>
        <div data-stagger="200" class="space-y-2.5">
            @foreach ($enfants as [$nom, $classe, $initiale, $moyenne, $absences, $evals])
                <div data-reveal="right" data-delai="300" class="rounded-[18px] bg-white p-3 shadow-[0_10px_22px_-16px_rgb(15_23_42/.3)] dark:bg-[#1E293B]">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#6366F1]/15 text-[13px] font-bold text-[#6366F1]">{{ $initiale }}</span>
                        <span class="min-w-0 flex-1"><span class="block truncate text-[12px] font-bold">{{ $nom }}</span><span class="mt-0.5 inline-block rounded-md bg-[#6366F1]/10 px-1.5 py-0.5 text-[8px] font-semibold text-[#6366F1]">{{ $classe }}</span></span>
                        <x-site.icone nom="chevron" class="h-3 w-3 text-gray-300" />
                    </div>
                    <div class="mt-2.5 grid grid-cols-3 border-t border-gray-100 pt-2 text-center dark:border-white/10">
                        @foreach ([[$moyenne, 'MOYENNE', 'text-[#4F46E5] dark:text-[#A5B4FC]'], [$absences, 'ABSENCES', 'text-red-500'], [$evals, 'ÉVALS', 'text-blue-500']] as [$v, $l, $c])
                            <span><span class="block text-[14px] font-bold {{ $c }}">{{ $v }}</span><span class="block text-[7px] font-bold text-gray-400">{{ $l }}</span></span>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
