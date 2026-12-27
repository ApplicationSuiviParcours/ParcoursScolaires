@extends('layouts.site')
@section('titre', __('Mentions légales'))
@php $v = fn ($cle) => config("site.$cle") ?: __('[à compléter]'); @endphp

@section('contenu')
    <x-site.page-legale :titre="__('Mentions légales')" mis-a-jour="27/12/2026">
        <h2>{{ __('Éditeur du site') }}</h2>
        <dl>
            <dt>{{ __('Nom ou raison sociale') }}</dt><dd>{{ $v('editeur') }}</dd>
            <dt>{{ __('Forme juridique') }}</dt><dd>{{ $v('forme_juridique') }}</dd>
            <dt>{{ __('Immatriculation') }}</dt><dd>{{ $v('immatriculation') }}</dd>
            <dt>{{ __('Adresse') }}</dt><dd>{{ $v('adresse') }}</dd>
            <dt>{{ __('Contact') }}</dt><dd>{{ collect([config('site.email')])->concat(array_column(\App\Support\Site::telephones(), 'affiche'))->filter()->implode(' · ') ?: __('[à compléter]') }}</dd>
            <dt>{{ __('Responsable de la publication') }}</dt><dd>{{ $v('responsable_publication') }}</dd>
        </dl>

        <h2>{{ __('Hébergement') }}</h2>
        <p>{{ $v('hebergeur') }}</p>

        <h2>{{ __('Propriété intellectuelle') }}</h2>
        <p>{{ __('Le nom GEST\'PARC, le logo, les textes, les images et le logiciel sont protégés. Toute reproduction sans autorisation écrite de l\'éditeur est interdite.') }}</p>

        <h2>{{ __('Données personnelles') }}</h2>
        <p>{{ __('Le traitement des données personnelles est décrit dans la') }} <a href="{{ route('site.confidentialite') }}">{{ __('politique de confidentialité') }}</a>.</p>
    </x-site.page-legale>
@endsection
