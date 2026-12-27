@php($champ = \App\Support\Ui::CHAMP)
<x-guest-layout>
    @include('layouts.partials.entete-invite', [
        'titre' => 'Confirmez votre mot de passe',
        'texte' => 'Cette partie est protégée : saisissez à nouveau votre mot de passe pour continuer.',
        'icone' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
    ])

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf
        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Mot de passe</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" autofocus class="{{ $champ }}">
            @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="{{ \App\Support\Ui::bouton('principal') }} w-full">Confirmer</button>
        @if (Route::has('password.request'))
            <p class="text-center"><a href="{{ route('password.request') }}" class="text-sm font-medium text-gray-500 hover:text-primary-700">Mot de passe oublié ?</a></p>
        @endif
    </form>
</x-guest-layout>
