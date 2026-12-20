@php $couleurs = ['libre' => 'bg-gray-200 text-gray-800', 'a_venir' => 'bg-blue-100 text-blue-900', 'actif' => 'bg-green-100 text-green-900', 'bientot' => 'bg-yellow-100 text-yellow-900', 'tolerance' => 'bg-orange-100 text-orange-900', 'expire' => 'bg-red-100 text-red-900']; @endphp
<span class="inline-block px-2 py-1 text-xs font-semibold rounded-full whitespace-nowrap {{ $couleurs[$s['etat']] }}">{{ \App\Services\AbonnementService::ETATS[$s['etat']] }}</span>
@if($s['fin'])<span class="text-xs text-gray-700 whitespace-nowrap">fin le {{ $s['fin']->format('d/m/Y') }}</span>@endif
