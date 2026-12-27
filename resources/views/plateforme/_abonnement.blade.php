@php $prochain = $situation['fin'] && $situation['fin']->gte(today()) ? $situation['fin']->copy()->addDay() : today(); @endphp
<section class="bg-white rounded-xl border border-gray-200 shadow-sm" x-data="{ annuler: null }">
    <div class="px-5 sm:px-6 py-4 border-b border-gray-200 flex flex-wrap items-center gap-3"><h3 class="text-base font-bold text-gray-900">Abonnement</h3>@include('plateforme._abonnement-etat', ['s' => $situation])</div>
    @foreach($errors->abonnement->all() as $m)<p class="px-5 sm:px-6 pt-3 text-sm text-red-600">{{ $m }}</p>@endforeach
    <ul class="divide-y divide-gray-100 text-sm text-gray-800">
        @forelse($abonnements as $a)
            <li class="px-5 sm:px-6 py-3">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 {{ $a->annule_le ? 'text-gray-500' : '' }}">
                    <span class="font-semibold {{ $a->annule_le ? 'line-through' : '' }}">{{ $a->formule_nom }}</span>
                    <span>du {{ $a->debut->format('d/m/Y') }} au {{ $a->fin->format('d/m/Y') }}</span>
                    <span class="tabular-nums">{{ \App\Models\Abonnement::prix($a->montant) }}, {{ \App\Models\Abonnement::MODES[$a->mode] ?? $a->mode }}{{ $a->reference ? " ($a->reference)" : '' }}</span>
                    <span>{{ $a->max_eleves ? "$a->max_eleves élèves maximum" : 'élèves sans limite' }}</span>
                    @unless($a->annule_le)<button type="button" @click="annuler = annuler === {{ $a->id }} ? null : {{ $a->id }}" class="ml-auto text-red-700 font-medium hover:underline">Annuler</button>@endunless
                </div>
                @if($a->annule_le)<p class="text-red-700">Annulé le {{ $a->annule_le->format('d/m/Y') }} par {{ $a->annule_par }} : {{ $a->annule_motif }}</p>
                @else<form x-show="annuler === {{ $a->id }}" x-cloak method="POST" action="{{ route('plateforme.abonnements.annuler', [$etablissement, $a]) }}" class="mt-2 flex flex-col sm:flex-row gap-2">@csrf @method('PATCH')<input name="motif" required minlength="5" maxlength="255" aria-label="Motif de l'annulation" placeholder="Motif de l'annulation" class="{{ $champ }}"><button class="px-4 py-2.5 text-sm font-semibold bg-red-700 text-white rounded-lg hover:bg-red-800 whitespace-nowrap">Confirmer l'annulation</button></form>@endif
            </li>
        @empty
            <li class="px-5 sm:px-6 py-4 text-gray-700">Aucun abonnement : cette école utilise la plateforme sans limite.</li>
        @endforelse
    </ul>
    @if($formules->isEmpty())
        <p class="px-5 sm:px-6 py-4 border-t border-gray-200 text-sm text-gray-700">Pour abonner cette école, <a href="{{ route('plateforme.formules') }}" class="font-semibold text-blue-900 underline">créez d'abord une formule</a>.</p>
    @else
        <form method="POST" action="{{ route('plateforme.abonnements.store', $etablissement) }}" class="px-5 sm:px-6 py-4 border-t border-gray-200 grid grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6 gap-3 items-end"
              x-data="{ prix: @js($formules->pluck('prix', 'id')), formule: @js((string) old('formule_id', $formules->first()->id)), montant: @js(old('montant', $formules->first()->prix)) }">
            @csrf
            <label class="text-xs font-semibold text-gray-700">Formule<select name="formule_id" x-model="formule" @change="montant = prix[formule]" class="mt-1 {{ $champ }}">@foreach($formules as $f)<option value="{{ $f->id }}">{{ $f->nom }} ({{ $f->duree_mois }} mois)</option>@endforeach</select></label>
            <label class="text-xs font-semibold text-gray-700">À partir du<input name="debut" type="date" required value="{{ old('debut', $prochain->toDateString()) }}" class="mt-1 {{ $champ }}"></label>
            <label class="text-xs font-semibold text-gray-700">Montant reçu<input name="montant" type="number" min="0" required x-model="montant" class="mt-1 {{ $champ }}"></label>
            <label class="text-xs font-semibold text-gray-700">Mode<select name="mode" class="mt-1 {{ $champ }}">@foreach(\App\Models\Abonnement::MODES as $v => $l)<option value="{{ $v }}" @selected(old('mode') === $v)>{{ $l }}</option>@endforeach</select></label>
            <label class="text-xs font-semibold text-gray-700">Référence<input name="reference" maxlength="100" value="{{ old('reference') }}" class="mt-1 {{ $champ }}"></label>
            <button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Enregistrer</button>
        </form>
    @endif
</section>
