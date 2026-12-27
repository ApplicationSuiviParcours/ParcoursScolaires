@extends('layouts.site')
@section('titre', __('Politique de confidentialité'))
@section('description', __('Comment GEST\'PARC collecte, utilise et protège les données personnelles des visiteurs du site, des écoles, des élèves et des familles.'))
@php
    $contact = config('site.email');
    $telephones = array_column(\App\Support\Site::telephones(), 'affiche');
    $whatsapp = \App\Support\Site::whatsapp();
@endphp

@section('contenu')
    <x-site.page-legale :titre="__('Politique de confidentialité')" mis-a-jour="28/12/2026">
        <p>{{ __('Cette page explique quelles données personnelles GEST’PARC utilise, pourquoi, et quels sont vos droits. Elle concerne deux situations : votre visite sur ce site, et l\'utilisation de l\'application GEST’PARC par une école.') }}</p>

        <h2>{{ __('Votre visite sur ce site') }}</h2>
        <p><strong>{{ __('Demande de démonstration.') }}</strong> {{ __('Quand vous remplissez le formulaire, nous recevons votre nom, votre établissement, votre pays, l\'effectif de l\'école, votre téléphone, votre message et, si vous le donnez, votre e-mail. Ces informations servent uniquement à vous recontacter au sujet de votre demande. Elles sont supprimées automatiquement trois ans après notre dernier échange.') }}</p>
        <p><strong>{{ __('Cookies.') }}</strong> {{ __('Le site utilise seulement les cookies nécessaires à son fonctionnement : la session et la protection des formulaires. Le choix du thème clair ou sombre est gardé dans votre navigateur. Il n\'y a ni publicité, ni outil de mesure d\'audience, ni cookie de réseau social.') }}</p>

        <h2>{{ __('L\'utilisation de GEST’PARC par une école') }}</h2>
        <p><strong>{{ __('Qui est responsable ?') }}</strong> {{ __('L\'école qui utilise GEST’PARC est responsable des données de ses élèves, de leurs parents et de son personnel. GEST’PARC traite ces données pour son compte, uniquement pour fournir le service.') }}</p>
        <p><strong>{{ __('Quelles données ?') }}</strong> {{ __('Selon ce que l\'école enregistre :') }}</p>
        <ul>
            <li>{{ __('identité et coordonnées des élèves, des parents et du personnel ;') }}</li>
            <li>{{ __('scolarité : classes, notes, bulletins, absences, décisions de fin d\'année, parcours ;') }}</li>
            <li>{{ __('frais de scolarité et paiements ;') }}</li>
            <li>{{ __('comptes de connexion et journal des actions importantes.') }}</li>
        </ul>
        <p><strong>{{ __('Qui y a accès ?') }}</strong> {{ __('Seulement les personnes autorisées par l\'école, selon leur rôle : un parent voit ses propres enfants, un enseignant ses classes. L\'équipe GEST’PARC n\'y accède que pour l\'assistance ou la maintenance. Les données ne sont jamais vendues ni utilisées pour de la publicité.') }}</p>
        @if (config('site.lieu_donnees'))
            <p><strong>{{ __('Où sont-elles stockées ?') }}</strong> {{ __('Les données sont hébergées :lieu.', ['lieu' => config('site.lieu_donnees')]) }}</p>
        @endif
        <p><strong>{{ __('Combien de temps ?') }}</strong> {{ __('Tant que l\'école utilise GEST’PARC, puis :mois mois après la fin de son abonnement. Pendant ce délai, elle peut tout consulter et exporter. Ensuite, les données peuvent être supprimées définitivement, après avoir prévenu l\'école.', ['mois' => config('abonnement.conservation_mois')]) }}</p>

        <h2>{{ __('L\'application mobile') }}</h2>
        <p>{{ __('L\'application affiche les données que l\'école a enregistrées pour l\'élève ou le parent connecté. Sur le téléphone, elle garde seulement de quoi rester connecté (dans l\'espace protégé du téléphone), le choix du thème et, si vous le demandez, votre identifiant. Elle ne contient ni publicité, ni outil de mesure d\'audience, ni outil de suivi.') }}</p>
        <p>{{ __('Les polices de caractères de l\'application peuvent être téléchargées depuis le service Google Fonts : l\'adresse du téléphone sur Internet est alors transmise à Google.') }}</p>

        <h2>{{ __('Sécurité') }}</h2>
        <p>{{ __('Espaces séparés pour chaque école, accès par rôle, mots de passe protégés, connexion chiffrée et sauvegarde chaque nuit. Le détail est sur la page') }} <a href="{{ route('site.securite') }}">{{ __('Sécurité') }}</a>.</p>

        <h2>{{ __('Vos droits') }}</h2>
        <p>{{ __('Vous pouvez demander à consulter, corriger ou supprimer vos données, ou vous opposer à leur utilisation, dans les conditions prévues par les lois sur la protection des données qui s\'appliquent à vous, dont le RGPD pour les personnes situées dans l\'Union européenne.') }}</p>
        <ul>
            <li>{{ __('Pour les données enregistrées par une école (élève, parent, personnel) : adressez-vous d\'abord à l\'école.') }}</li>
            <li>
                {{ __('Pour une demande de démonstration, ou si l\'école ne vous répond pas :') }}
                @if ($contact)<a href="mailto:{{ $contact }}">{{ $contact }}</a>@endif
                @if ($telephones){{ $contact ? ' · ' : '' }}{{ implode(' · ', $telephones) }}@endif
                @if ($whatsapp) · <a href="{{ $whatsapp }}" target="_blank" rel="noopener">{{ __('WhatsApp') }}</a>@endif
                @if (! $contact && ! $telephones && ! $whatsapp){{ __('[contact à compléter]') }}@endif
            </li>
        </ul>
        <p>{{ __('Vous pouvez aussi vous adresser à l\'autorité de protection des données de votre pays.') }}</p>

        <h2>{{ __('Changements') }}</h2>
        <p>{{ __('Cette politique peut évoluer. La date de dernière mise à jour est indiquée en haut de la page.') }}</p>
    </x-site.page-legale>
@endsection
