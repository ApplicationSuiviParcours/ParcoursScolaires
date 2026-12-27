@php($champ = \App\Support\Ui::CHAMP)
<x-guest-layout>
    @include('layouts.partials.entete-invite', [
        'titre' => 'Nouveau mot de passe',
        'texte' => 'Choisissez un mot de passe d\'au moins 8 caractères.',
        'icone' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
    ])

    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Adresse e-mail</label>
            <input id="email" type="email" name="email" value="{{ $email ?? old('email') }}" required autocomplete="email" class="{{ $champ }}">
            @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Nouveau mot de passe</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" autofocus class="{{ $champ }}">
            @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password-confirm" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Confirmer le mot de passe</label>
            <input id="password-confirm" type="password" name="password_confirmation" required autocomplete="new-password" class="{{ $champ }}">
        </div>
        <button type="submit" class="{{ \App\Support\Ui::bouton('principal') }} w-full">Enregistrer le mot de passe</button>
        <p class="text-center"><a href="{{ route('login') }}" class="text-sm font-medium text-gray-500 hover:text-primary-700">Retour à la connexion</a></p>
    </form>
</x-guest-layout>
