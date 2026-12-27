@extends('layouts.site')
@section('titre', __('Conditions d\'utilisation'))
@section('description', __('Conditions d\'utilisation du service GEST\'PARC par les écoles, leur personnel, les élèves et les parents.'))

@section('contenu')
    <x-site.page-legale :titre="__('Conditions d\'utilisation')" mis-a-jour="28/12/2026">
        <h2>{{ __('Le service') }}</h2>
        <p>{{ __('GEST’PARC est un service en ligne de gestion scolaire et de suivi du parcours des élèves. Il comprend un site pour le personnel des écoles et une application mobile pour les élèves, les parents et les enseignants.') }}</p>

        <h2>{{ __('Accès') }}</h2>
        <p>{{ __('Une école accède au service par un abonnement. Elle crée les comptes de son personnel, de ses élèves et de leurs parents. Chaque compte est personnel : son identifiant et son mot de passe ne doivent pas être partagés. Toute utilisation d\'un compte est réputée faite par son titulaire.') }}</p>

        <h2>{{ __('Rôle de l\'école') }}</h2>
        <p>{{ __('L\'école est responsable des informations qu\'elle enregistre (élèves, notes, paiements, messages…), de leur exactitude, et du choix des personnes à qui elle donne un accès. Elle informe ses élèves, leurs parents et son personnel de l\'utilisation de GEST’PARC.') }}</p>

        <h2>{{ __('Utilisation correcte') }}</h2>
        <p>{{ __('Il est interdit d\'utiliser le service pour enregistrer des contenus illégaux, d\'essayer d\'accéder aux données d\'une autre école ou d\'une autre personne, ou de perturber le fonctionnement du service. En cas d\'abus, un compte peut être suspendu.') }}</p>

        <h2>{{ __('Abonnement') }}</h2>
        <p>{{ __('La durée et le prix de l\'abonnement sont fixés avec l\'école. À la fin de l\'abonnement, le service continue de fonctionner pendant :jours jours. Ensuite, l\'école passe en lecture seule : elle peut tout consulter et exporter, mais plus rien enregistrer.', ['jours' => config('abonnement.tolerance_jours')]) }}</p>
        <p>{{ __('Les données de l\'école sont gardées :mois mois après la fin de l\'abonnement. Un renouvellement pendant ce délai rétablit tout. Passé ce délai, les données peuvent être supprimées définitivement, après avoir prévenu l\'école.', ['mois' => config('abonnement.conservation_mois')]) }}</p>

        <h2>{{ __('Disponibilité') }}</h2>
        <p>{{ __('Nous faisons notre possible pour que le service soit disponible en permanence et que les données soient sauvegardées chaque nuit. Des interruptions peuvent avoir lieu pour la maintenance ou en cas de panne ; nous les limitons au maximum.') }}</p>

        <h2>{{ __('Données') }}</h2>
        <p>{{ __('Les données enregistrées par l\'école lui appartiennent. Leur traitement est décrit dans la') }} <a href="{{ route('site.confidentialite') }}">{{ __('politique de confidentialité') }}</a>.</p>

        <h2>{{ __('Propriété intellectuelle') }}</h2>
        <p>{{ __('Le logiciel GEST’PARC, son nom et son logo restent la propriété de leur éditeur. L\'abonnement donne un droit d\'utilisation, pas de propriété.') }}</p>

        <h2>{{ __('Changements') }}</h2>
        <p>{{ __('Ces conditions peuvent évoluer. En cas de changement important, les écoles sont prévenues avant son entrée en vigueur.') }}</p>

        <h2>{{ __('Contact') }}</h2>
        <p>
            {{ __('Pour toute question :') }}
            @php $telephones = array_column(\App\Support\Site::telephones(), 'affiche'); $whatsapp = \App\Support\Site::whatsapp(); @endphp
            @if (config('site.email'))<a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a>@endif
            @if ($telephones){{ config('site.email') ? ' · ' : '' }}{{ implode(' · ', $telephones) }}@endif
            @if ($whatsapp) · <a href="{{ $whatsapp }}" target="_blank" rel="noopener">{{ __('WhatsApp') }}</a>@endif
            @if (! config('site.email') && ! $telephones && ! $whatsapp)<a href="{{ route('site.demo') }}">{{ __('page de contact') }}</a>@endif
        </p>
    </x-site.page-legale>
@endsection
