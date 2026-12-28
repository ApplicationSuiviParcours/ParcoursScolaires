@extends('layouts.app')

@php
    use App\Support\Ui;
    $ecole = \App\Models\Etablissement::courant();
@endphp

@section('title', 'Tarifs')
@section('sous-titre', 'Les frais de l\'école et leur montant pour ' . $annee->nom . ', payables en une ou plusieurs tranches.')
@section('actions')
    @if($types->where('actif', true)->isNotEmpty())
        <x-ui.bouton icone="plus" :href="route('finances.tarifs.create', ['annee' => $annee->id])">Nouveau tarif</x-ui.bouton>
    @endif
@endsection

@section('content')
<div class="space-y-6">
    @include('finances._onglets')

    @if($grilles->isEmpty())
        <div class="{{ Ui::CARTE }}">
            <x-ui.vide titre="Aucun tarif pour cette année" :texte="$types->isEmpty() ? 'Commencez par créer un frais ci-dessous (inscription, scolarité…).' : 'Fixez le montant de chaque frais.'">
                @if($types->where('actif', true)->isNotEmpty())<x-ui.bouton icone="plus" :href="route('finances.tarifs.create', ['annee' => $annee->id])">Nouveau tarif</x-ui.bouton>@endif
            </x-ui.vide>
        </div>
    @else
    <x-ui.tableau>
        <x-slot:tete>
            <th class="{{ Ui::TH }}">Frais</th>
            <th class="{{ Ui::TH }}">Pour</th>
            <th class="{{ Ui::TH }} text-right">Montant</th>
            <th class="{{ Ui::TH }} hidden md:table-cell">Tranches</th>
            <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
        </x-slot:tete>
        @foreach($grilles as $g)
            <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                <td class="{{ Ui::TD }}"><a href="{{ route('finances.tarifs.edit', $g) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $g->typeFrais->nom }}</a></td>
                <td class="{{ Ui::TD }}">{{ $g->portee }}</td>
                <td class="{{ Ui::TD }} whitespace-nowrap text-right font-medium tabular-nums text-gray-900 dark:text-white">{{ $ecole->montant($g->montant) }}</td>
                <td class="{{ Ui::TD }} hidden text-xs md:table-cell">
                    @foreach($g->echeances as $e)<p class="whitespace-nowrap">{{ $e->libelle }} : <span class="tabular-nums">{{ $ecole->montant($e->montant) }}</span> <span class="text-gray-500">avant le {{ $e->date_limite->format('d/m/Y') }}</span></p>@endforeach
                </td>
                <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                    <x-ui.action :href="route('finances.tarifs.edit', $g)" icone="modifier" titre="Modifier" />
                    <form method="POST" action="{{ route('finances.tarifs.destroy', $g) }}" class="inline" onsubmit="return confirm('Supprimer ce tarif ? Les frais correspondants seront retirés aux élèves.')">
                        @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                    </form>
                </td>
            </tr>
        @endforeach
    </x-ui.tableau>
    @endif

    <x-ui.carte titre="Frais de l'école" sous-titre="Les sortes de frais (inscription, scolarité, cantine…). Un frais inactif ne peut plus recevoir de tarif." serre>
        @error('nom', 'type')<div class="px-5 pt-4"><x-ui.alerte type="erreur">{{ $message }}</x-ui.alerte></div>@enderror
        <div class="divide-y divide-gray-100 dark:divide-white/10">
            @foreach($types->concat([null]) as $t)
                @php $i = $t?->id ?? 'nouveau'; @endphp
                <form method="POST" action="{{ $t ? route('finances.types.update', $t) : route('finances.types.store') }}" class="grid grid-cols-1 items-end gap-3 px-5 py-4 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1.4fr_auto] {{ $t ? '' : 'bg-gray-50/60 dark:bg-white/[0.02]' }}">
                    @csrf @if($t) @method('PUT') @endif
                    <div><label for="nom-{{ $i }}" class="{{ Ui::ETIQUETTE }}">{{ $t ? 'Nom' : 'Nouveau frais' }}</label><input id="nom-{{ $i }}" name="nom" required maxlength="100" value="{{ $t?->nom }}" placeholder="Exemple : Scolarité" class="{{ Ui::CHAMP }}"></div>
                    <div><label for="cat-{{ $i }}" class="{{ Ui::ETIQUETTE }}">Catégorie</label><select id="cat-{{ $i }}" name="categorie" class="{{ Ui::CHAMP }}">@foreach(\App\Models\TypeFrais::CATEGORIES as $v => $l)<option value="{{ $v }}" @selected($t?->categorie === $v)>{{ $l }}</option>@endforeach</select></div>
                    <div><label for="obl-{{ $i }}" class="{{ Ui::ETIQUETTE }}">Application</label><select id="obl-{{ $i }}" name="obligatoire" class="{{ Ui::CHAMP }}"><option value="1" @selected($t?->obligatoire ?? true)>Tous les élèves inscrits</option><option value="0" @selected($t && ! $t->obligatoire)>Au choix, élève par élève</option></select></div>
                    <div class="flex items-center gap-3">
                        @if($t)<input type="hidden" name="actif" value="0"><label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" name="actif" value="1" @checked($t->actif) class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500"> Actif</label>@endif
                        <x-ui.bouton :genre="$t ? 'secondaire' : 'principal'" taille="petit" type="submit" class="ml-auto">{{ $t ? 'Enregistrer' : 'Ajouter' }}</x-ui.bouton>
                    </div>
                </form>
            @endforeach
        </div>
    </x-ui.carte>
</div>
@endsection
