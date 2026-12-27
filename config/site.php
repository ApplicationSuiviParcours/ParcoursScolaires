<?php

/*
| Informations du site de présentation. À remplir dans .env avant la mise en ligne.
| Un champ vide n'est pas affiché sur le site (pas de faux numéro ni de fausse adresse).
*/
return [
    // Contact commercial
    'email' => env('SITE_EMAIL'),
    'telephone' => env('SITE_TELEPHONE'),
    // Numéro WhatsApp au format international sans + ni espaces, par exemple 242060000000
    'whatsapp' => env('SITE_WHATSAPP'),
    'adresse' => env('SITE_ADRESSE'),

    // Mentions légales
    'editeur' => env('SITE_EDITEUR'),
    'forme_juridique' => env('SITE_FORME_JURIDIQUE'),
    'immatriculation' => env('SITE_IMMATRICULATION'),
    'responsable_publication' => env('SITE_RESPONSABLE_PUBLICATION'),
    'hebergeur' => env('SITE_HEBERGEUR'),
    // Pays où sont stockées les données, par exemple « en France » ou « au Congo »
    'lieu_donnees' => env('SITE_LIEU_DONNEES'),
];
