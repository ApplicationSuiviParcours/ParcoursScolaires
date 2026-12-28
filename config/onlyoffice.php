<?php

/*
 * Éditeur de documents OnlyOffice Docs (édition Community, gratuite), installé à côté de GEST'PARC.
 * Sans adresse, la bibliothèque de documents marche (envoi, téléchargement, versions),
 * mais le bouton « Modifier » est remplacé par un message.
 */
return [
    // Adresse du serveur OnlyOffice vue par le navigateur, ex. https://docs.mon-ecole.com
    'url' => rtrim((string) env('ONLYOFFICE_URL', ''), '/'),

    // Adresse du serveur OnlyOffice vue par GEST'PARC, pour récupérer les fichiers enregistrés.
    // Par défaut la même ; à changer si les deux tournent sur la même machine (ex. http://127.0.0.1:8080).
    'url_interne' => rtrim((string) env('ONLYOFFICE_URL_INTERNE', env('ONLYOFFICE_URL', '')), '/'),

    // Adresse de GEST'PARC vue par le serveur OnlyOffice (téléchargement du fichier et rappel d'enregistrement).
    // Par défaut l'adresse de l'application ; en local avec Podman : http://host.containers.internal:8000
    'url_application' => rtrim((string) env('ONLYOFFICE_URL_APPLICATION', ''), '/'),

    // Secret partagé avec le serveur OnlyOffice (sa variable JWT_SECRET). Obligatoire.
    'secret' => (string) env('ONLYOFFICE_SECRET', ''),

    // Taille maximale d'un document envoyé, en kilo-octets
    'taille_max' => 20480,
];
