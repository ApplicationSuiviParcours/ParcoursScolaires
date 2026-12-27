<x-guest-layout>
    @include('layouts.partials.entete-invite', [
        'titre' => 'Espace réservé',
        'texte' => 'Administration de l\'établissement et de la plateforme.',
        'icone' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
    ])

    @php($status = session('status'))
    @if (! empty($status) && ! is_array($status))
        <x-ui.alerte type="succes" class="mb-5">{{ $status }}</x-ui.alerte>
    @endif

    <x-ui.alerte type="attention" class="mb-5">Les tentatives sont enregistrées : après 3 échecs, l'accès est bloqué 5 minutes.</x-ui.alerte>

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="role" value="administrateur">

        <div>
            <label for="credential" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Adresse e-mail</label>
            <input id="credential" type="email" name="credential" value="{{ old('credential') }}" required autofocus autocomplete="email"
                   placeholder="nom@ecole.cg" class="{{ \App\Support\Ui::CHAMP }}">
            <x-input-error :messages="$errors->get('credential')" class="mt-1 text-xs" />
        </div>

        @include('auth.partials.mot-de-passe')

        <div class="flex items-center justify-between gap-3 text-sm">
            <label for="remember_me" class="flex cursor-pointer select-none items-center gap-2 text-gray-600 dark:text-gray-300">
                <input id="remember_me" type="checkbox" name="remember" class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-white/20 dark:bg-white/5">
                Se souvenir de moi
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="font-medium text-primary-700 hover:underline dark:text-primary-300">Mot de passe oublié ?</a>
            @endif
        </div>

        <button type="submit" class="{{ \App\Support\Ui::bouton('principal') }} w-full">Se connecter</button>
    </form>

    <p class="mt-6 border-t border-gray-100 pt-5 text-center text-xs dark:border-white/10">
        <a href="{{ route('login.enseignant') }}" class="font-medium text-gray-500 hover:text-primary-700 dark:text-gray-400">Vous êtes enseignant ? Espace enseignant</a>
    </p>
</x-guest-layout>
