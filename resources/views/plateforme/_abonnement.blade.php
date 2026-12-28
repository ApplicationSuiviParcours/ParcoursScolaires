@php $prochain = $situation['fin'] && $situation['fin']->gte(today()) ? $situation['fin']->copy()->addDay() : today(); @endphp
<section class="{{ \App\Support\Ui::CARTE }}" x-data="{ annuler: null }">
    <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 px-5 py-4 dark:border-white/10"><h3 class="text-base font-semibold text-gray-900 dark:text-white">Abonnement</h3>@include('plateforme._abonnement-etat', ['s' => $situation])</div>
    @foreach($errors->abonnement->all() as $m)<p class="px-5 pt-3 text-sm font-medium text-red-600">{{ $m }}</p>@endforeach
    <ul class="divide-y divide-gray-100 text-sm text-gray-700 dark:divide-white/10 dark:text-gray-300">
        @forelse($abonnements as $a)
            <li class="px-5 py-3">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 {{ $a->annule_le ? 'text-gray-500' : '' }}">
                    <span class="font-medium text-gray-900 dark:text-white {{ $a->annule_le ? 'line-through' : '' }}">{{ $a->formule_nom }}</span>
                    <span>du {{ $a->debut->format('d/m/Y') }} au {{ $a->fin->format('d/m/Y') }}</span>
                    <span class="tabular-nums">{{ \App\Models\Abonnement::prix($a->montant) }}, {{ \App\Models\Abonnement::MODES[$a->mode] ?? $a->mode }}{{ $a->reference ? " ($a->reference)" : '' }}</span>
                    <span>{{ $a->max_eleves ? "$a->max_eleves élèves maximum" : 'élèves sans limite' }}</span>
                    @unless($a->annule_le)<button type="button" @click="annuler = annuler === {{ $a->id }} ? null : {{ $a->id }}" class="ml-auto text-sm font-medium text-red-600 hover:underline">Annuler</button>@endunless
                </div>
                @if($a->annule_le)<p class="text-red-600 dark:text-red-400">Annulé le {{ $a->annule_le->format('d/m/Y') }} par {{ $a->annule_par }} : {{ $a->annule_motif }}</p>
                @else<form x-show="annuler === {{ $a->id }}" x-cloak method="POST" action="{{ route('plateforme.abonnements.annuler', [$etablissement, $a]) }}" class="mt-2 flex flex-col sm:flex-row gap-2">@csrf @method('PATCH')<input name="motif" required minlength="5" maxlength="255" aria-label="Motif de l'annulation" placeholder="Motif de l'annulation" class="{{ $champ }}"><x-ui.bouton genre="danger" type="submit" class="whitespace-nowrap">Confirmer l'annulation</x-ui.bouton></form>@endif
            </li>
        @empty
            <li class="px-5 py-4 text-gray-500">Aucun abonnement : cette école utilise la plateforme sans limite.</li>
        @endforelse
    </ul>
    @if($formules->isEmpty())
        <p class="border-t border-gray-100 px-5 py-4 text-sm text-gray-600 dark:border-white/10 dark:text-gray-400">Pour abonner cette école, <a href="{{ route('plateforme.formules') }}" class="font-medium text-primary-700 hover:underline dark:text-primary-300">créez d'abord une formule</a>.</p>
    @else
        <form method="POST" action="{{ route('plateforme.abonnements.store', $etablissement) }}" class="grid grid-cols-2 items-end gap-3 border-t border-gray-100 bg-gray-50/60 px-5 py-4 dark:border-white/10 dark:bg-white/[0.02] lg:grid-cols-3 2xl:grid-cols-6"
              x-data="{ prix: @js($formules->pluck('prix', 'id')), formule: @js((string) old('formule_id', $formules->first()->id)), montant: @js(old('montant', $formules->first()->prix)) }">
            @csrf
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Formule<select name="formule_id" x-model="formule" @change="montant = prix[formule]" class="mt-1 {{ $champ }}">@foreach($formules as $f)<option value="{{ $f->id }}">{{ $f->nom }} ({{ $f->duree_mois }} mois)</option>@endforeach</select></label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">À partir du<input name="debut" type="date" required value="{{ old('debut', $prochain->toDateString()) }}" class="mt-1 {{ $champ }}"></label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Montant reçu<input name="montant" type="number" min="0" required x-model="montant" class="mt-1 {{ $champ }}"></label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Mode<select name="mode" class="mt-1 {{ $champ }}">@foreach(\App\Models\Abonnement::MODES as $v => $l)<option value="{{ $v }}" @selected(old('mode') === $v)>{{ $l }}</option>@endforeach</select></label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Référence<input name="reference" maxlength="100" value="{{ old('reference') }}" class="mt-1 {{ $champ }}"></label>
            <x-ui.bouton type="submit">Abonner</x-ui.bouton>
        </form>
    @endif
</section>
