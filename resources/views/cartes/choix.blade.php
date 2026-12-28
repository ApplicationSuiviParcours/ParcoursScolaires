@extends('layouts.app')

@section('header')
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">Cartes scolaires · {{ $classe->nom }}</h2>
@endsection

@section('content')
<form method="GET" action="{{ route('admin.classes.cartes', $classe) }}" class="max-w-3xl space-y-6"
      x-data="{ choisis: @js($eleves->modelKeys()), tous: @js($eleves->modelKeys()) }">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="p-5 sm:p-6 flex flex-wrap items-end justify-between gap-3 border-b border-gray-200">
            <div>
                <h3 class="text-base font-bold text-gray-900">Élèves à imprimer</h3>
                <p class="mt-1 text-sm text-gray-600">Année {{ $classe->anneeScolaire->nom }} · <span x-text="choisis.length"></span> sur {{ $eleves->count() }} cochés</p>
            </div>
            <div class="flex gap-4 text-sm font-medium">
                <button type="button" @click="choisis = [...tous]" class="text-primary-700 hover:underline dark:text-primary-300">Tout cocher</button>
                <button type="button" @click="choisis = []" class="text-primary-700 hover:underline dark:text-primary-300">Tout décocher</button>
            </div>
        </div>

        <ul class="divide-y divide-gray-100 dark:divide-white/5">
            @foreach ($eleves as $eleve)
                @php $numero = $numeros[$eleve->id] ?? 1; @endphp
                <li>
                    <label class="flex items-center gap-4 px-5 sm:px-6 py-3 cursor-pointer hover:bg-gray-50">
                        <input type="checkbox" name="eleves[]" value="{{ $eleve->id }}" x-model.number="choisis" class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        @if ($eleve->photo)
                            <img src="{{ Storage::url($eleve->photo) }}" alt="" class="h-9 w-9 rounded-full object-cover">
                        @else
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-600">{{ \Illuminate\Support\Str::upper(mb_substr((string) $eleve->prenom, 0, 1) . mb_substr((string) $eleve->nom, 0, 1)) }}</span>
                        @endif
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-gray-900">{{ \Illuminate\Support\Str::upper($eleve->nom) }} {{ $eleve->prenom }}</span>
                            <span class="block text-xs text-gray-600 font-mono">{{ $eleve->matricule }}</span>
                        </span>
                        @if ($numero > 1)
                            <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">Carte n° {{ $numero }}</span>
                        @endif
                    </label>
                </li>
            @endforeach
        </ul>
    </div>

    <fieldset class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6">
        <legend class="sr-only">Format d'impression</legend>
        <h3 class="text-base font-bold text-gray-900">Format</h3>
        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            @foreach ([['a4', 'Feuille A4 à découper', 'Recto-verso, avec repères de coupe'], ['imprimante', 'Imprimante de cartes', 'Une carte par page, au format exact']] as [$valeur, $titre, $aide])
                <label class="flex cursor-pointer gap-3 rounded-lg border border-gray-300 px-4 py-3 has-[:checked]:border-primary-600 has-[:checked]:bg-primary-50 dark:has-[:checked]:bg-primary-500/10">
                    <input type="radio" name="format" value="{{ $valeur }}" @checked($loop->first) class="mt-0.5 h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500">
                    <span><span class="block text-sm font-semibold text-gray-900">{{ $titre }}</span><span class="block text-xs text-gray-600">{{ $aide }}</span></span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ route('admin.classes.show', $classe) }}" class="inline-flex items-center rounded-full border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Retour à la classe</a>
        <button :disabled="choisis.length === 0" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 disabled:opacity-50 disabled:cursor-not-allowed dark:bg-primary-500 dark:hover:bg-primary-400">
            <span x-text="'Imprimer ' + choisis.length + (choisis.length > 1 ? ' cartes' : ' carte')">Imprimer</span>
        </button>
    </div>
</form>
@endsection
