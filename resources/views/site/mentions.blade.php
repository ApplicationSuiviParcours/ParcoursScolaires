@extends('layouts.site')
@section('titre', __('Mentions légales'))
@php $v = fn ($cle) => config("site.$cle") ?: __('[à compléter]'); @endphp

@section('contenu')
    <x-site.page-legale :titre="__('Mentions légales')" mis-a-jour="27/12/2026">
        <h2>{{ __('Éditeur du site') }}</h2>
        {{-- Tableau à deux colonnes : libellé à gauche, valeur à droite --}}
        <dl class="!mt-5 text-[15px]">
            @foreach ([
                [__('Nom ou raison sociale'), $v('editeur')],
                [__('Forme juridique'), $v('forme_juridique')],
                [__('Immatriculation'), $v('immatriculation')],
                [__('Adresse'), $v('adresse')],
                [__('Contact'), collect([config('site.email')])->concat(array_column(\App\Support\Site::telephones(), 'affiche'))->filter()->implode(' · ') ?: __('[à compléter]')],
                [__('Responsable de la publication'), $v('responsable_publication')],
            ] as [$libelle, $valeur])
                <div class="grid gap-1 px-4 py-3 odd:bg-gray-50 dark:odd:bg-white/[0.04] sm:grid-cols-[15rem_1fr] sm:gap-6">
                    <dt class="!mt-0 font-medium text-gray-900 dark:text-gray-100">{{ $libelle }}</dt>
                    <dd class="{{ $valeur === __('[à compléter]') ? 'text-gray-400 dark:text-gray-500' : '' }}">{{ $valeur }}</dd>
                </div>
            @endforeach
        </dl>

        <h2>{{ __('Hébergement') }}</h2>
        <dl class="!mt-5 text-[15px]">
            @foreach ([[__('Hébergeur'), $v('hebergeur')], [__('Lieu des données'), $v('lieu_donnees')]] as [$libelle, $valeur])
                <div class="grid gap-1 px-4 py-3 odd:bg-gray-50 dark:odd:bg-white/[0.04] sm:grid-cols-[15rem_1fr] sm:gap-6">
                    <dt class="!mt-0 font-medium text-gray-900 dark:text-gray-100">{{ $libelle }}</dt>
                    <dd class="{{ $valeur === __('[à compléter]') ? 'text-gray-400 dark:text-gray-500' : '' }}">{{ $valeur }}</dd>
                </div>
            @endforeach
        </dl>

        <h2>{{ __('Propriété intellectuelle') }}</h2>
        <p>{{ __('Le nom GEST’PARC, le logo, les textes, les images et le logiciel sont protégés. Toute reproduction sans autorisation écrite de l\'éditeur est interdite.') }}</p>

        <h2>{{ __('Données personnelles') }}</h2>
        <p>{{ __('Le traitement des données personnelles est décrit dans la') }} <a href="{{ route('site.confidentialite') }}">{{ __('politique de confidentialité') }}</a>.</p>
    </x-site.page-legale>
@endsection
