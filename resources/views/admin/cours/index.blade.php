@extends('layouts.app')
@section('title', 'Cours')
@php $champ = 'px-3 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white'; @endphp
@section('content')
<div class="space-y-6">
    <form method="GET" class="flex flex-wrap items-end gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Titre ou description" aria-label="Rechercher un cours" class="{{ $champ }} flex-1 min-w-[12rem]">
        <select name="matiere" aria-label="Matière" class="{{ $champ }}"><option value="">Toutes les matières</option>@foreach($matieres as $m)<option value="{{ $m->id }}" @selected(request('matiere') == $m->id)>{{ $m->nom }}</option>@endforeach</select>
        <select name="classe" aria-label="Classe" class="{{ $champ }}"><option value="">Toutes les classes</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected(request('classe') == $c->id)>{{ $c->nom }}</option>@endforeach</select>
        <select name="etat" aria-label="État" class="{{ $champ }}"><option value="">Tous</option><option value="masque" @selected(request('etat') === 'masque')>Masqués</option></select>
        <button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Filtrer</button>
    </form>
    @error('motif')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
    <section class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto" x-data="{ masquer: null }">
        <table class="w-full text-sm text-left text-gray-800">
            <thead class="bg-gray-50 text-xs uppercase text-gray-700"><tr><th class="px-4 py-3">Cours</th><th class="px-4 py-3">Enseignant</th><th class="px-4 py-3">Classes</th><th class="px-4 py-3">État</th><th class="px-4 py-3 text-right">Ouvertures</th><th class="px-4 py-3"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($cours as $c)
                    <tr>
                        <td class="px-4 py-3"><p class="font-semibold">{{ $c->titre }}</p><p class="text-xs text-gray-600">{{ $c->matiere->nom }}, {{ $c->anneeScolaire->nom }}, {{ $c->taille_lisible }}</p>@if($c->masque_le)<p class="text-xs text-red-700">{{ $c->masque_motif }} ({{ $c->masque_par }})</p>@endif</td>
                        <td class="px-4 py-3">{{ $c->enseignant->prenom }} {{ $c->enseignant->nom }}</td>
                        <td class="px-4 py-3">{{ $c->classes->pluck('nom')->implode(', ') }}</td>
                        <td class="px-4 py-3">@include('enseignant.cours._etat')</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $c->consultations_count }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('cours.fichier', $c->id) }}" target="_blank" class="text-blue-900 font-medium hover:underline">Ouvrir</a>
                            @if($c->masque_le)
                                <form method="POST" action="{{ route('admin.cours.masquer', $c) }}" class="inline ml-3">@csrf @method('PATCH')<button class="text-green-800 font-medium hover:underline">Réafficher</button></form>
                            @else
                                <button type="button" @click="masquer = masquer === {{ $c->id }} ? null : {{ $c->id }}" class="ml-3 text-red-700 font-medium hover:underline">Masquer</button>
                            @endif
                        </td>
                    </tr>
                    @if(!$c->masque_le)
                        <tr x-show="masquer === {{ $c->id }}" x-cloak class="bg-gray-50"><td colspan="6" class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.cours.masquer', $c) }}" class="flex flex-col sm:flex-row gap-2">@csrf @method('PATCH')
                                <input name="motif" required minlength="5" maxlength="255" aria-label="Motif" placeholder="Motif, envoyé à l'enseignant" class="{{ $champ }} flex-1">
                                <button class="px-4 py-2.5 text-sm font-semibold bg-primary-600 text-white rounded-full hover:bg-primary-700">Masquer ce cours</button>
                            </form>
                        </td></tr>
                    @endif
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-700">Aucun cours. Les enseignants les déposent depuis leur espace, menu « Mes cours ».</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    {{ $cours->links() }}
    <form method="POST" action="{{ route('admin.cours.reglages') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center gap-3">
        @csrf @method('PUT')
        <label class="flex-1 flex items-center gap-2 text-sm text-gray-800"><input type="checkbox" name="cours_notifier_parents" value="1" @checked(\App\Models\Etablissement::courant()->cours_notifier_parents) class="rounded border-gray-300"> Prévenir aussi les parents quand un cours est publié</label>
        <button class="px-4 py-2.5 text-sm font-semibold border border-blue-900 text-blue-900 rounded-lg hover:bg-blue-50">Enregistrer</button>
    </form>
</div>
@endsection
