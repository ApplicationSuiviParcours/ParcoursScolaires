{{-- Semaine type en colonnes (lundi → vendredi, samedi/dimanche s'il y a cours).
     <x-ui.semaine :emplois="$emplois" detail="classe|enseignant" :modifier="true" />
     detail : ce qu'on affiche sous la matière (la classe, ou l'enseignant). modifier : lien vers la modification du créneau. --}}
@props(['emplois', 'detail' => 'classe', 'modifier' => false])
@php
    $parJour = $emplois->groupBy(fn ($e) => (int) $e->jour);
    $jours = array_filter(\App\Models\EmploiDuTemps::JOURS, fn ($n) => $n <= 5 || isset($parJour[$n]), ARRAY_FILTER_USE_KEY);
    $colonnes = [5 => 'lg:grid-cols-5', 6 => 'lg:grid-cols-6', 7 => 'lg:grid-cols-7'][count($jours)];
@endphp
<div {{ $attributes->merge(['class' => "grid grid-cols-1 gap-4 sm:grid-cols-2 $colonnes"]) }}>
    @foreach($jours as $numero => $jour)
        @php $aujourdhui = now()->dayOfWeekIso === $numero; @endphp
        <section class="{{ \App\Support\Ui::CARTE }} overflow-hidden {{ $aujourdhui ? 'ring-2 ring-primary-500' : '' }}" aria-label="{{ $jour }}">
            <h2 class="flex items-center justify-between border-b border-gray-100 px-4 py-3 text-sm font-semibold text-gray-900 dark:border-white/10 dark:text-white">
                {{ $jour }}
                @if($aujourdhui)<x-ui.badge couleur="primaire">Aujourd'hui</x-ui.badge>@endif
            </h2>
            @forelse(($parJour[$numero] ?? collect())->sortBy('heure_debut') as $emploi)
                <div class="group relative border-b border-gray-100 px-4 py-3 last:border-0 dark:border-white/5">
                    <p class="text-xs font-medium tabular-nums text-primary-700 dark:text-primary-300">{{ mb_substr($emploi->heure_debut ?? '', 0, 5) }} – {{ mb_substr($emploi->heure_fin ?? '', 0, 5) }}</p>
                    <p class="mt-0.5 font-medium text-gray-900 dark:text-white">{{ $emploi->matiere?->nom ?? 'Matière' }}</p>
                    <p class="text-xs text-gray-500">
                        {{ $detail === 'enseignant' ? ($emploi->enseignant ? $emploi->enseignant->prenom . ' ' . $emploi->enseignant->nom : 'Sans enseignant') : $emploi->classe?->nom }}{{ $emploi->salle ? ' · ' . (str_starts_with(mb_strtolower($emploi->salle), 'salle') ? $emploi->salle : 'salle ' . $emploi->salle) : '' }}
                    </p>
                    @if($modifier)
                        <a href="{{ route('admin.emploi_du_temps.edit', $emploi) }}" class="absolute inset-0" title="Modifier ce créneau"><span class="sr-only">Modifier ce créneau</span></a>
                    @endif
                </div>
            @empty
                <p class="px-4 py-6 text-center text-sm text-gray-400">Pas de cours</p>
            @endforelse
        </section>
    @endforeach
</div>
