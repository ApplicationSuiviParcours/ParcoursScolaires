<x-guest-layout>
    @include('layouts.partials.entete-invite', ['titre' => 'Espace enseignant', 'texte' => 'Connectez-vous avec votre adresse e-mail.'])

    @if (session('status'))
        <x-ui.alerte type="succes" class="mb-6">{{ session('status') }}</x-ui.alerte>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-6">
        @csrf
        <input type="hidden" name="role" value="enseignant">

        <x-acces.champ nom="credential" type="email" libelle="Adresse e-mail" placeholder="nom@ecole.cg" autocomplete="email" autofocus />
        <x-acces.champ nom="password" libelle="Mot de passe" mot-de-passe autocomplete="current-password" />

        <div class="flex items-center justify-between gap-3 text-sm">
            <label for="remember_me" class="flex cursor-pointer select-none items-center gap-2 text-gray-500 dark:text-gray-400">
                <input id="remember_me" type="checkbox" name="remember" class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-white/20 dark:bg-white/5">
                Se souvenir de moi
            </label>
            <a href="{{ route('password.request') }}" class="font-medium text-primary-600 hover:underline dark:text-primary-400">Mot de passe oublié ?</a>
        </div>

        <div class="pt-2"><button type="submit" class="{{ \App\Support\Ui::BOUTON_ACCES }}">Se connecter</button></div>
    </form>

    <div class="mt-8 space-y-1.5 text-center text-sm text-gray-400">
        <p>Première connexion ? Demandez votre mot de passe provisoire à l'établissement.</p>
        <p>Élève ou parent ? <a href="{{ route('application-mobile') }}" class="font-semibold text-primary-600 hover:underline dark:text-primary-400">Application mobile</a></p>
    </div>
</x-guest-layout>
