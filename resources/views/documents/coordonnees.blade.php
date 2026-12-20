@php
    $lignes = array_filter([
        implode(', ', array_filter([$ecole->adresse, $ecole->ville])),
        $ecole->telephone ? "Tél : $ecole->telephone" : null,
        $ecole->boite_postale ? "B.P. : $ecole->boite_postale" : null,
        $ecole->email,
        $ecole->site_web,
        $ecole->numero_autorisation ? "Autorisation n° $ecole->numero_autorisation" : null,
    ]);
@endphp
{!! implode($separateur ?? ' · ', array_map('e', $lignes)) !!}
