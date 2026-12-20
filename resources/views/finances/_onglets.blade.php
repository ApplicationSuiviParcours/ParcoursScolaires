@php
    $onglets = ['finances.tableau' => 'Tableau de bord', 'finances.eleves' => 'Élèves', 'finances.retards' => 'Retards', 'finances.journal' => 'Journal de caisse', 'finances.tarifs' => 'Tarifs'];
    $annees = isset($annee) ? \App\Models\AnneeScolaire::query()->orderByDesc('date_debut')->get(['id', 'nom']) : collect();
@endphp
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
    <nav class="flex gap-1 overflow-x-auto" aria-label="Finances">
        @foreach($onglets as $route => $libelle)
            @php $actif = request()->routeIs($route, "$route.*"); @endphp
            <a href="{{ route($route, array_filter(['annee' => request('annee')])) }}" @if($actif) aria-current="page" @endif
               class="px-4 py-2 text-sm font-semibold rounded-lg whitespace-nowrap {{ $actif ? 'bg-blue-900 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">{{ $libelle }}</a>
        @endforeach
    </nav>
    @if($annees->count() > 1)
        <form method="GET" class="flex items-center gap-2">
            <label for="annee" class="text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">Année scolaire</label>
            <select id="annee" name="annee" onchange="this.form.submit()" class="px-3 py-2 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white">
                @foreach($annees as $a)<option value="{{ $a->id }}" @selected($a->id === $annee->id)>{{ $a->nom }}</option>@endforeach
            </select>
            <noscript><button>OK</button></noscript>
        </form>
    @endif
</div>
