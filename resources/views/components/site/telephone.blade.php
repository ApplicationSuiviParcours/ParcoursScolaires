{{-- Cadre de téléphone pour montrer un écran de l'application mobile GEST'PARC (données fictives) --}}
<div {{ $attributes->merge(['class' => 'rounded-[2.8rem] bg-gray-950 p-2.5 shadow-[0_40px_80px_-30px_rgb(15_23_42/.55)] ring-1 ring-white/10']) }}>
    <div class="relative overflow-hidden rounded-[2.3rem] bg-[#F8FAFC] font-sans dark:bg-[#0F172A]">
        <span aria-hidden="true" class="absolute left-1/2 top-2 z-20 h-5 w-20 -translate-x-1/2 rounded-full bg-gray-950"></span>
        {{ $slot }}
    </div>
</div>
