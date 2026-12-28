<x-ui.badge :couleur="['brouillon' => 'gris', 'programme' => 'primaire', 'publie' => 'vert', 'masque' => 'rouge'][$c->etat] ?? 'gris'">{{ \App\Models\Cours::ETATS[$c->etat] }}</x-ui.badge>
@if($c->etat === 'programme')<span class="mt-1 block text-xs text-gray-500">le {{ $c->publie_le->format('d/m/Y à H:i') }}</span>@endif
