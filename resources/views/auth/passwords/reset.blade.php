<x-guest-layout>
    @include('layouts.partials.entete-invite', ['titre' => 'Nouveau mot de passe', 'texte' => 'Au moins 8 caractères.'])

    <form method="POST" action="{{ route('password.update') }}" class="space-y-6">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-acces.champ nom="email" type="email" libelle="Adresse e-mail" :valeur="$email ?? old('email')" autocomplete="email" />
        <x-acces.champ nom="password" libelle="Nouveau mot de passe" mot-de-passe autocomplete="new-password" minlength="8" autofocus />
        <x-acces.champ nom="password_confirmation" libelle="Confirmer le mot de passe" mot-de-passe autocomplete="new-password" minlength="8" />
        <div class="pt-2"><button type="submit" class="{{ \App\Support\Ui::BOUTON_ACCES }}">Enregistrer le mot de passe</button></div>
    </form>

    <p class="mt-8 text-center text-sm text-gray-400"><a href="{{ route('login') }}" class="font-semibold text-primary-600 hover:underline dark:text-primary-400">Retour à la connexion</a></p>
</x-guest-layout>
