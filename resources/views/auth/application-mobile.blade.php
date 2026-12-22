<x-guest-layout>
    <div class="text-center">
        <div class="inline-flex items-center justify-center w-20 h-20 mx-auto rounded-3xl bg-blue-900 shadow-xl mb-6">
            <svg class="w-10 h-10 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
        </div>
        <h2 class="text-2xl font-extrabold text-gray-900">Élèves et parents : utilisez l'application mobile</h2>
        <p class="mt-4 text-gray-600">
            Notes, bulletins, absences, emploi du temps, paiements, cours et parcours scolaire
            se consultent dans l'application <strong>GEST'PARC</strong> sur votre téléphone.
            Connectez-vous avec le même matricule et le même mot de passe.
        </p>
        @if(config('app.application_mobile'))
            <a href="{{ config('app.application_mobile') }}" class="mt-6 inline-flex items-center px-6 py-3 rounded-xl bg-blue-900 text-white font-semibold hover:bg-blue-800">
                Télécharger l'application
            </a>
        @else
            <p class="mt-6 text-sm text-gray-500">Demandez le lien de téléchargement à votre établissement.</p>
        @endif
        <p class="mt-8 text-sm text-gray-500">
            Personnel de l'établissement ? <a href="{{ route('login') }}" class="font-semibold text-blue-900 hover:underline">Se connecter au site</a>
        </p>
    </div>
</x-guest-layout>
