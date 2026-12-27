{{-- Choix de l'année scolaire des pages des finances (les pages elles-mêmes sont dans le menu de gauche) --}}
@php $annees = isset($annee) ? \App\Models\AnneeScolaire::query()->orderByDesc('date_debut')->get(['id', 'nom']) : collect(); @endphp
@if($annees->count() > 1)
    <form method="GET" class="flex items-center justify-end gap-2">
        <label for="annee" class="whitespace-nowrap text-sm text-gray-600">Année scolaire</label>
        <select id="annee" name="annee" onchange="this.form.submit()" class="{{ str_replace('w-full', 'w-auto', \App\Support\Ui::CHAMP) }}">
            @foreach($annees as $a)<option value="{{ $a->id }}" @selected($a->id === $annee->id)>{{ $a->nom }}</option>@endforeach
        </select>
        <noscript><button class="{{ \App\Support\Ui::bouton('secondaire', 'petit') }}">Afficher</button></noscript>
    </form>
@endif
