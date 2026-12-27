<?php

/*
| Informations du site de présentation. À remplir dans .env avant la mise en ligne.
| Un champ vide n'est pas affiché sur le site (pas de faux numéro ni de fausse adresse).
*/
return [
    // Contact commercial
    'email' => env('SITE_EMAIL'),
    // Un ou plusieurs numéros séparés par « / », par exemple « 06 705 4207 / 067746860 »
    'telephone' => env('SITE_TELEPHONE'),
    // Indicatif ajouté aux numéros saisis sans indicatif (Congo : 242)
    'indicatif' => env('SITE_INDICATIF', '242'),
    // Numéro WhatsApp, local ou international
    'whatsapp' => env('SITE_WHATSAPP'),
    'adresse' => env('SITE_ADRESSE'),

    // Tarifs : false = toujours « Devis sur mesure » ; true = afficher les formules actives avec leur prix
    'prix_publics' => env('SITE_PRIX_PUBLICS', false),

    // Mentions légales
    'editeur' => env('SITE_EDITEUR'),
    'forme_juridique' => env('SITE_FORME_JURIDIQUE'),
    'immatriculation' => env('SITE_IMMATRICULATION'),
    'responsable_publication' => env('SITE_RESPONSABLE_PUBLICATION'),
    'hebergeur' => env('SITE_HEBERGEUR'),
    // Pays où sont stockées les données, par exemple « en France » ou « au Congo »
    'lieu_donnees' => env('SITE_LIEU_DONNEES'),
];
