<?php

return [
    'monnaie' => env('ABONNEMENT_MONNAIE', 'FCFA'),
    // Jours pendant lesquels tout fonctionne encore après la fin de l'abonnement
    'tolerance_jours' => (int) env('ABONNEMENT_TOLERANCE_JOURS', 15),
    // Jours avant la fin où l'administrateur de l'école est prévenu
    'alerte_jours' => 30,
    // Mois pendant lesquels les données d'une école sont gardées après la fin de son abonnement (annoncé sur le site)
    'conservation_mois' => 12,
    'rappels' => [30, 7, 1],
];
