<x-guest-layout>
    @include('layouts.partials.entete-invite', ['titre' => 'Mot de passe oublié ?', 'texte' => 'Nous vous enverrons un lien pour en choisir un nouveau.'])

    @if (session('status'))
        <x-ui.alerte type="succes" class="mb-6">{{ session('status') }}</x-ui.alerte>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-6">
        @csrf
        <x-acces.champ nom="email" type="email" libelle="Adresse e-mail" placeholder="nom@ecole.cg" autocomplete="email" autofocus />
        <div class="pt-2"><button type="submit" class="{{ \App\Support\Ui::BOUTON_ACCES }}">Envoyer le lien</button></div>
    </form>

    <p class="mt-8 text-center text-sm text-gray-400">Vous vous en souvenez ? <a href="{{ route('login') }}" class="font-semibold text-primary-600 hover:underline dark:text-primary-400">Se connecter</a></p>
</x-guest-layout>
