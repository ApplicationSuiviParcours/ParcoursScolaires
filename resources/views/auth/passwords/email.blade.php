@php($champ = \App\Support\Ui::CHAMP)
<x-guest-layout>
    @include('layouts.partials.entete-invite', [
        'titre' => 'Mot de passe oublié ?',
        'texte' => 'Indiquez votre adresse e-mail : nous vous enverrons un lien pour choisir un nouveau mot de passe.',
        'icone' => 'M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z',
    ])

    @if (session('status'))
        <x-ui.alerte type="succes" class="mb-5">{{ session('status') }}</x-ui.alerte>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Adresse e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus class="{{ $champ }}">
            @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="{{ \App\Support\Ui::bouton('principal') }} w-full">Envoyer le lien</button>
        <p class="text-center"><a href="{{ route('login') }}" class="text-sm font-medium text-gray-500 hover:text-primary-700">Retour à la connexion</a></p>
    </form>
</x-guest-layout>
