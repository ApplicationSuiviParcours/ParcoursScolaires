{{-- Accueil de l'élève dans l'application mobile GEST'PARC (reproduction, données fictives) --}}
@php
    $services = [
        ['notes', __('Mes Notes'), '#6366F1'],
        ['absences', __('Mes Absences'), '#F43F5E'],
        ['document', __('Mes Bulletins'), '#F59E0B'],
        ['parcours', __('Mon Parcours'), '#8B5CF6'],
    ];
@endphp
<div class="text-[#0F172A] dark:text-[#F8FAFC]">
    {{-- En-tête en dégradé, comme dans l'application --}}
    <div class="relative overflow-hidden bg-gradient-to-br from-[#4F46E5] to-[#7471C9] px-4 pb-5 pt-9 text-white">
        <span aria-hidden="true" class="absolute -right-6 -top-6 h-28 w-28 rounded-full bg-white/5"></span>
        <x-site.icone nom="chapeau" class="absolute -bottom-2 -left-3 h-20 w-20 text-white/5" />
        <div class="relative flex items-center justify-between">
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/20"><x-site.icone nom="menu" class="h-4 w-4" /></span>
            <div class="flex items-center gap-1.5">
                <span class="relative flex h-8 w-8 items-center justify-center rounded-full bg-white/20"><x-site.icone nom="cloche" class="h-4 w-4" /><span class="absolute -right-0.5 -top-0.5 flex h-3.5 min-w-3.5 items-center justify-center rounded-full border border-[#4F46E5] bg-red-500 px-0.5 text-[7px] font-bold">2</span></span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/20"><x-site.icone nom="lune" class="h-4 w-4" /></span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-white/50 bg-white/20 text-[11px] font-bold">AM</span>
            </div>
        </div>
        <span class="relative mt-6 inline-flex items-center gap-1 rounded-full bg-white/20 px-2.5 py-1 text-[8px] font-bold tracking-wider"><x-site.icone nom="verifie" class="h-3 w-3" />PORTAIL ÉLÈVE</span>
        <p class="relative mt-2.5 text-[22px] font-bold leading-none tracking-tight">{{ __('Salut, Awa') }} 👋</p>
        <p class="relative mt-1.5 text-[11px] text-white/80">{{ __('Voici le résumé de votre scolarité.') }}</p>
    </div>

    <div class="space-y-4 px-4 pb-5 pt-4">
        <p class="text-[15px] font-bold tracking-tight">{{ __('Ma Situation') }}</p>
        <div class="flex items-center gap-3 rounded-[18px] border border-[#6366F1]/10 bg-white p-3.5 shadow-[0_10px_20px_-12px_rgb(99_102_241/.35)] dark:bg-[#1E293B]">
            <span class="flex h-10 w-10 items-center justify-center rounded-[13px] bg-[#6366F1]/15 text-[#6366F1]"><x-site.icone nom="chapeau" class="h-5 w-5" /></span>
            <span class="min-w-0 flex-1"><span class="block text-[7.5px] font-bold tracking-widest text-[#6366F1]">CLASSE ACTUELLE</span><span class="block text-[14px] font-bold">3e A</span></span>
            <span class="flex items-center gap-1 rounded-[9px] bg-green-500/10 px-2 py-1 text-[7.5px] font-bold text-green-600"><span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>INSCRIT</span>
        </div>

        <div>
            <p class="text-[7.5px] font-bold tracking-widest text-[#6366F1]/70">ACCÈS RAPIDE</p>
            <p class="text-[15px] font-bold tracking-tight">{{ __('Mes Services') }}</p>
        </div>
        <div data-stagger="90" class="grid grid-cols-2 gap-2.5">
            @foreach ($services as [$icone, $titre, $couleur])
                <div data-reveal="scale" data-delai="700" class="flex h-[86px] flex-col rounded-[18px] border bg-white p-3 dark:bg-[#1E293B]" style="border-color: {{ $couleur }}1f; box-shadow: 0 10px 22px -14px {{ $couleur }}66">
                    <span class="flex h-8 w-8 items-center justify-center rounded-[11px]" style="background: {{ $couleur }}1f; color: {{ $couleur }}"><x-site.icone :nom="$icone" class="h-4 w-4" /></span>
                    <span class="mt-auto text-[11px] font-bold tracking-tight">{{ $titre }}</span>
                    <span class="flex items-center gap-0.5 text-[8px] font-bold" style="color: {{ $couleur }}">{{ __('Consulter') }}<x-site.icone nom="chevron" class="h-2 w-2" /></span>
                </div>
            @endforeach
        </div>
    </div>
</div>
