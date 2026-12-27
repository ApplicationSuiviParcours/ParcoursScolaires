<x-guest-layout>
    @include('layouts.partials.entete-invite', ['titre' => 'Confirmez votre mot de passe', 'texte' => 'Cette partie est protégée : saisissez à nouveau votre mot de passe.'])

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-6">
        @csrf
        <x-acces.champ nom="password" libelle="Mot de passe" mot-de-passe autocomplete="current-password" autofocus />
        <div class="pt-2"><button type="submit" class="{{ \App\Support\Ui::BOUTON_ACCES }}">Confirmer</button></div>
    </form>

    @if (Route::has('password.request'))
        <p class="mt-8 text-center text-sm text-gray-400"><a href="{{ route('password.request') }}" class="font-semibold text-primary-600 hover:underline dark:text-primary-400">Mot de passe oublié ?</a></p>
    @endif
</x-guest-layout>
