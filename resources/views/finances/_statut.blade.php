@php
    $couleurs = ['exonere' => 'bg-gray-100 text-gray-800', 'paye' => 'bg-green-100 text-green-800', 'retard' => 'bg-red-100 text-red-800', 'partiel' => 'bg-yellow-100 text-yellow-800', 'a_payer' => 'bg-blue-100 text-blue-800'];
@endphp
<span class="inline-block px-2.5 py-1 text-xs font-semibold rounded-full whitespace-nowrap {{ $couleurs[$frais->statut] }}">{{ \App\Models\FraisEleve::STATUTS[$frais->statut] }}@if($frais->statut === 'retard') ({{ $frais->jours_de_retard }} j)@endif</span>
