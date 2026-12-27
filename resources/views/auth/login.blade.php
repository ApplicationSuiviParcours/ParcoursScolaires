<x-guest-layout>
    @include('layouts.partials.entete-invite', [
        'titre' => 'Connexion',
        'texte' => 'Enseignants : saisissez votre matricule et votre mot de passe.',
        'icone' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
    ])

    @if (session('status'))
        <x-ui.alerte type="succes" class="mb-5">{{ session('status') }}</x-ui.alerte>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="role" value="user">

        <div>
            <label for="credential" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Matricule</label>
            <input id="credential" type="text" name="credential" value="{{ old('credential') }}" required autofocus autocomplete="username"
                   placeholder="Ex. : ENS2026M0001" class="{{ \App\Support\Ui::CHAMP }} font-medium tracking-wide">
            <x-input-error :messages="$errors->get('credential')" class="mt-1 text-xs" />
        </div>

        @include('auth.partials.mot-de-passe')

        <div class="flex items-center justify-between gap-3 text-sm">
            <label for="remember_me" class="flex cursor-pointer select-none items-center gap-2 text-gray-600 dark:text-gray-300">
                <input id="remember_me" type="checkbox" name="remember" class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-white/20 dark:bg-white/5">
                Se souvenir de moi
            </label>
            <a href="{{ route('password.request') }}" class="font-medium text-primary-700 hover:underline dark:text-primary-300">Mot de passe oublié ?</a>
        </div>

        <button type="submit" class="{{ \App\Support\Ui::bouton('principal') }} w-full">Se connecter</button>
    </form>

    <div class="mt-6 space-y-2 border-t border-gray-100 pt-5 text-center text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
        <p>Première connexion ? Demandez votre mot de passe provisoire à l'établissement.</p>
        <p>Élève ou parent ? <a href="{{ route('application-mobile') }}" class="font-medium text-primary-700 hover:underline dark:text-primary-300">Votre espace est dans l'application mobile</a></p>
    </div>
</x-guest-layout>
