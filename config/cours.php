<?php

return [
    // Taille maximale d'un support, en Mo. La limite d'envoi de PHP (upload_max_filesize) s'applique aussi.
    'taille_max_mo' => (int) env('COURS_TAILLE_MAX_MO', 20),
];
