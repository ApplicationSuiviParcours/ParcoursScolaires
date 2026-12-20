{{-- Vu par l'administrateur de l'école ; tout le monde est prévenu quand plus rien ne s'enregistre. --}}
@php $s = auth()->user()?->etablissement_id ? app(\App\Services\AbonnementService::class)->situation((int) auth()->user()->etablissement_id) : ['etat' => 'libre']; @endphp
@if(($s['etat'] === 'expire' && !session('error')) || (in_array($s['etat'], ['bientot', 'tolerance'], true) && auth()->user()->isAdmin()))
    <div role="status" class="px-4 sm:px-6 py-3 text-sm font-medium {{ $s['etat'] === 'bientot' ? 'bg-yellow-100 text-yellow-950' : 'bg-red-100 text-red-950' }}">
        @if($s['etat'] === 'bientot') L'abonnement de l'école se termine le {{ $s['fin']->format('d/m/Y') }}. Contactez GEST'PARC pour le renouveler.
        @elseif($s['etat'] === 'tolerance') L'abonnement de l'école est terminé depuis le {{ $s['fin']->format('d/m/Y') }}. À partir du {{ $s['blocage']->format('d/m/Y') }}, plus rien ne pourra être enregistré.
        @else L'abonnement de l'école est terminé. Vous pouvez tout consulter et exporter, mais rien ne peut être enregistré avant son renouvellement.
        @endif
    </div>
@endif
