@extends('layouts.app')

@section('title', 'Relevé de notes')

@section('header')
    <div class="flex items-center justify-between">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Relevé de notes - ') }} {{ $eleve->nom_complet }}
        </h2>
        <a href="{{ route('admin.eleves.show', $eleve) }}" class="inline-flex items-center px-4 py-2 rounded-full font-semibold text-xs uppercase tracking-widest transition ease-in-out duration-150 border border-gray-300 bg-white text-gray-700 shadow-sm hover:bg-gray-50 dark:border-white/15 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10">
            Retour
        </a>
    </div>
@endsection

@section('content')
<div class="">
    <div class="">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 bg-white border-b border-gray-200">
                
                <!-- Filtre de période -->
                <div class="mb-6">
                    <form method="GET" action="{{ route('admin.eleves.releve-notes', $eleve) }}" class="flex flex-wrap items-center gap-4">
                        <label for="periode" class="text-sm font-medium text-gray-700">Sélectionner la période :</label>
                        <select name="periode" id="periode" onchange="this.form.submit()" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                            @foreach(\App\Models\Etablissement::courant()->periodes() as $p)
                                <option value="{{ $p }}" @selected(($periode) == $p)>{{ $p }}</option>
                            @endforeach
                        </select>
                        <label for="annee_scolaire_id" class="text-sm font-medium text-gray-700">Année :</label>
                        <select name="annee_scolaire_id" id="annee_scolaire_id" onchange="this.form.submit()" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                            @foreach(\App\Models\AnneeScolaire::orderByDesc('date_debut')->get() as $a)
                                <option value="{{ $a->id }}" @selected($anneeScolaire?->id === $a->id)>{{ $a->nom }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                <div class="mb-6 flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-bold text-gray-800">{{ $periode }}@if($anneeScolaire) · {{ $anneeScolaire->nom }}@endif</h3>
                        <p class="text-sm text-gray-500">Moyenne de la période : <span class="font-bold text-blue-900">{{ $moyenne ? number_format($moyenne, 2) : '--' }}/20</span></p>
                    </div>
                    <a href="{{ route('admin.eleves.releve-notes-pdf', ['eleve' => $eleve->id, 'periode' => $periode, 'annee_scolaire_id' => $anneeScolaire?->id]) }}" class="inline-flex items-center px-4 py-2 bg-primary-600 text-white rounded-md text-xs font-bold uppercase tracking-widest hover:bg-primary-700 transition-colors">
                        Télécharger PDF
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Matière</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Évaluation</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Note</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Coeff.</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Appréciation</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($notes as $note)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ \Carbon\Carbon::parse($note->evaluation->date_evaluation)->format('d/m/Y') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ $note->evaluation->matiere->nom }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-500">{{ $note->evaluation->nom }}</div>
                                        <div class="text-[10px] text-gray-400 uppercase tracking-widest">{{ $note->evaluation->type_libelle }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 text-sm font-bold rounded {{ $note->note_sur_20 >= 10 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                            {{ number_format($note->note_sur_20, 2) }}/20
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ $note->evaluation->coefficient }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ $note->appreciation ?? '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                        Aucune note trouvée pour cette période.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
