@php $couleurs = ['brouillon' => 'bg-gray-200 text-gray-800', 'programme' => 'bg-blue-100 text-blue-900', 'publie' => 'bg-green-100 text-green-900', 'masque' => 'bg-red-100 text-red-900']; @endphp
<span class="inline-block px-2 py-1 text-xs font-semibold rounded-full whitespace-nowrap {{ $couleurs[$c->etat] }}">{{ \App\Models\Cours::ETATS[$c->etat] }}</span>
@if($c->etat === 'programme')<span class="block mt-1 text-xs text-gray-600">le {{ $c->publie_le->format('d/m/Y à H:i') }}</span>@endif
