{{-- Section de formulaire : titre et explication à gauche, champs dans une carte à droite (sur grand écran).
     <x-ui.section titre="Identité" description="Telle qu'elle figure sur l'acte de naissance."> <x-ui.champ …/> … </x-ui.section>
     colonnes : 1, 2 ou 3 champs par ligne ; un champ prend toute la ligne avec class="sm:col-span-full". --}}
@props(['titre', 'description' => null, 'colonnes' => 2])
<div {{ $attributes->merge(['class' => 'grid grid-cols-1 gap-x-8 gap-y-4 lg:grid-cols-3']) }}>
    <div class="lg:pt-2">
        <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ $titre }}</h2>
        @if($description)<p class="mt-1 text-sm leading-relaxed text-gray-500 dark:text-gray-400">{{ $description }}</p>@endif
    </div>
    <div class="{{ \App\Support\Ui::CARTE }} p-5 sm:p-6 lg:col-span-2">
        <div class="grid grid-cols-1 gap-5 {{ [1 => '', 2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-2 lg:grid-cols-3'][$colonnes] ?? 'sm:grid-cols-2' }}">
            {{ $slot }}
        </div>
    </div>
</div>
