<?php

return [
    // Dossier des sauvegardes. Vide : « sauvegardes-gestparc » dans le dossier personnel du compte, hors du site web.
    'dossier' => env('SAUVEGARDES_DOSSIER'),
    'jours' => (int) env('SAUVEGARDES_JOURS', 30),
    // Commande d'export ; vide : mariadb-dump ou mysqldump
    'export' => env('SAUVEGARDES_EXPORT'),
];
