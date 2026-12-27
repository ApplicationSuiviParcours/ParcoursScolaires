<x-guest-layout>
    @include('layouts.partials.entete-invite', [
        'titre' => 'Élèves et parents : utilisez l\'application mobile',
        'icone' => 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z',
    ])

    <p class="text-center text-sm text-gray-600 dark:text-gray-300">
        Notes, bulletins, absences, emploi du temps, paiements, cours et parcours scolaire
        se consultent dans l'application <strong>GEST'PARC</strong> sur votre téléphone.
        Connectez-vous avec le même matricule et le même mot de passe.
    </p>

    <div class="mt-6 text-center">
        @if (config('app.application_mobile'))
            <a href="{{ config('app.application_mobile') }}" class="{{ \App\Support\Ui::bouton('principal') }} w-full">Télécharger l'application</a>
        @else
            <x-ui.alerte type="info">Demandez le lien de téléchargement à votre établissement.</x-ui.alerte>
        @endif
    </div>

    <p class="mt-6 border-t border-gray-100 pt-5 text-center text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
        Personnel de l'établissement ? <a href="{{ route('login') }}" class="font-medium text-primary-700 hover:underline dark:text-primary-300">Se connecter au site</a>
    </p>
</x-guest-layout>
