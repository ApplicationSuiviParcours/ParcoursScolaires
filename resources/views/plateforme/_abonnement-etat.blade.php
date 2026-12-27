@php $couleurs = ['libre' => 'gris', 'a_venir' => 'primaire', 'actif' => 'vert', 'bientot' => 'orange', 'tolerance' => 'orange', 'expire' => 'rouge']; @endphp
<x-ui.badge :couleur="$couleurs[$s['etat']]">{{ \App\Services\AbonnementService::ETATS[$s['etat']] }}</x-ui.badge>
@if($s['fin'])<span class="mt-0.5 block whitespace-nowrap text-xs text-gray-500">fin le {{ $s['fin']->format('d/m/Y') }}</span>@endif
