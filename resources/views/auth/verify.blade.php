<x-guest-layout>
    @include('layouts.partials.entete-invite', [
        'titre' => 'Vérifiez votre adresse e-mail',
        'texte' => 'Un lien de vérification vous a été envoyé. Ouvrez-le pour activer votre compte.',
        'icone' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
    ])

    @if (session('resent'))
        <x-ui.alerte type="succes" class="mb-5">Un nouveau lien vient d'être envoyé à votre adresse e-mail.</x-ui.alerte>
    @endif

    <div class="space-y-3">
        <form method="POST" action="{{ route('verification.resend') }}">
            @csrf
            <button type="submit" class="{{ \App\Support\Ui::bouton('principal') }} w-full">Renvoyer le lien</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="{{ \App\Support\Ui::bouton('discret') }} w-full">Se déconnecter</button>
        </form>
    </div>
</x-guest-layout>
