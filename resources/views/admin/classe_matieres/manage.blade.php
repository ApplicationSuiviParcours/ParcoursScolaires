@extends('layouts.app')

@php
    use App\Support\Ui;
    $coef = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $dejaLa = collect($classeMatieres)->pluck('matiere_id')->all();
    $disponibles = $matieres->reject(fn ($m) => in_array($m->id, $dejaLa));
@endphp

@section('title', $classe ? 'Matières de ' . $classe->nom : 'Gérer les matières d\'une classe')
@section('sous-titre', $classe ? count($classeMatieres) . ' matière(s) · total des coefficients ' . $coef($stats['coefficient_total'] ?? 0) : 'Choisissez une classe pour voir et modifier ses matières.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.classe_matieres.index')">Toutes les classes</x-ui.bouton>
@endsection

@section('content')
<form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
    <x-ui.champ label="Classe" nom="classe_id" class="w-full sm:w-72">
        <select id="classe_id" name="classe_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()">
            <option value="">Choisir…</option>
            @foreach($classes as $c)<option value="{{ $c->id }}" @selected($classeId == $c->id)>{{ $c->nom }}</option>@endforeach
        </select>
    </x-ui.champ>
    <noscript><x-ui.bouton genre="secondaire" type="submit">Afficher</x-ui.bouton></noscript>
</form>

@if($classe)
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <x-ui.tableau>
            <x-slot:tete>
                <th class="{{ Ui::TH }}">Matière</th>
                <th class="{{ Ui::TH }} text-right">Coefficient</th>
                <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
            </x-slot:tete>
            @forelse(collect($classeMatieres)->sortBy(fn ($cm) => $cm->matiere?->nom) as $cm)
                <tr>
                    <td class="{{ Ui::TD }}"><p class="font-medium text-gray-900 dark:text-white">{{ $cm->matiere?->nom }}</p><p class="text-xs text-gray-500">{{ $cm->matiere?->code }}</p></td>
                    <td class="{{ Ui::TD }} text-right font-medium tabular-nums">{{ $coef($cm->coefficient) }}</td>
                    <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                        <x-ui.action :href="route('admin.classe_matieres.edit', $cm)" icone="modifier" titre="Changer le coefficient" />
                        <form method="POST" action="{{ route('admin.classe_matieres.destroy', $cm) }}" class="inline" onsubmit="return confirm('Retirer {{ e(addslashes($cm->matiere?->nom)) }} de la classe ?')">
                            @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Retirer" danger />
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3"><x-ui.vide titre="Aucune matière dans cette classe" texte="Ajoutez-les avec le formulaire à côté." /></td></tr>
            @endforelse
        </x-ui.tableau>
    </div>

    <x-ui.carte class="self-start" titre="Ajouter une matière" sous-titre="Le coefficient proposé est celui de la matière ; vous pouvez l'ajuster pour cette classe.">
        @if($disponibles->isEmpty())
            <p class="text-sm text-gray-500">Toutes les matières sont déjà dans cette classe.</p>
        @else
            <form method="POST" action="{{ route('admin.classe_matieres.store') }}" class="space-y-4" x-data="{ coefs: @js($disponibles->pluck('coefficient', 'id')), coefficient: @js(old('coefficient', '')) }">
                @csrf
                <input type="hidden" name="classe_id" value="{{ $classe->id }}">
                <x-ui.champ label="Matière" nom="matiere_id" requis>
                    <select id="matiere_id" name="matiere_id" required class="{{ Ui::CHAMP }}" @change="coefficient = coefs[$event.target.value] ?? coefficient">
                        <option value="">Choisir…</option>
                        @foreach($disponibles as $m)<option value="{{ $m->id }}" @selected(old('matiere_id') == $m->id)>{{ $m->nom }}</option>@endforeach
                    </select>
                </x-ui.champ>
                <x-ui.champ label="Coefficient" nom="coefficient" requis aide="De 0,5 à 10.">
                    <input id="coefficient" type="number" name="coefficient" x-model="coefficient" required min="0.5" max="10" step="0.5" class="{{ Ui::CHAMP }}">
                </x-ui.champ>
                <x-ui.bouton type="submit" class="w-full">Ajouter</x-ui.bouton>
            </form>
        @endif
    </x-ui.carte>
</div>
@else
    <x-ui.carte><x-ui.vide titre="Aucune classe choisie" texte="Choisissez une classe ci-dessus." /></x-ui.carte>
@endif
@endsection
