{{-- Champ souligné des pages d'accès, avec une coche quand la saisie est valide.
     <x-acces.champ nom="email" type="email" libelle="Adresse e-mail" autocomplete="email" autofocus /> --}}
@props(['nom', 'libelle', 'type' => 'text', 'valeur' => null, 'placeholder' => ' ', 'motDePasse' => false])
@php($erreur = $errors->first($nom))
<div @if($motDePasse) x-data="{ visible: false }" @endif>
    <label for="{{ $nom }}" class="block text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $libelle }}</label>
    <div class="relative">
        <input id="{{ $nom }}" name="{{ $nom }}"
               @if($motDePasse) type="password" :type="visible ? 'text' : 'password'" @else type="{{ $type }}" value="{{ $valeur ?? old($nom) }}" @endif
               placeholder="{{ $placeholder }}"
               @if($erreur) aria-invalid="true" aria-describedby="{{ $nom }}-erreur" @endif
               {{ $attributes->merge(['required' => true, 'class' => \App\Support\Ui::CHAMP_ACCES . ($motDePasse ? ' pr-16' : '') . ($erreur ? ' border-red-400 dark:border-red-500/60' : '')]) }}>
        {{-- Coche : visible quand le champ est rempli et valide --}}
        <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 {{ $motDePasse ? 'right-8' : 'right-0' }} flex items-center opacity-0 transition-opacity peer-[:not(:placeholder-shown):valid]:opacity-100">
            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-primary-400 text-white dark:bg-primary-500">
                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </span>
        </span>
        @if($motDePasse)
            <button type="button" @click="visible = !visible" :aria-label="visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe'" aria-label="Afficher le mot de passe"
                    class="absolute inset-y-0 right-0 flex items-center pl-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                <svg x-show="!visible" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                <svg x-show="visible" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
            </button>
        @endif
    </div>
    @if($erreur)<p id="{{ $nom }}-erreur" class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $erreur }}</p>@endif
</div>
