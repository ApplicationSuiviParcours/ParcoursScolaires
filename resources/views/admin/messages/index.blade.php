@extends('layouts.app')

@php
    use App\Support\Ui;
    $destinataires = [
        'tous_parents' => ['Tous les parents', $stats['parents'] . ' compte(s) actif(s)'],
        'tous_enseignants' => ['Tous les enseignants', $stats['enseignants'] . ' compte(s) actif(s)'],
        'classe' => ['Les parents d\'une classe', 'Choisissez la classe'],
        'utilisateur' => ['Une personne', 'Parent ou enseignant'],
    ];
    $types = ['info' => ['Information', 'bg-blue-500'], 'success' => ['Bonne nouvelle', 'bg-green-500'], 'warning' => ['Attention', 'bg-amber-500'], 'error' => ['Urgent', 'bg-red-500']];
@endphp

@section('title', 'Envoyer un message')
@section('sous-titre', 'Le message arrive dans la cloche de notifications des destinataires, sur le web et sur l\'application mobile.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.messages.historique')">Historique</x-ui.bouton>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.messages.send') }}" class="space-y-8" x-data="{ dest: @js(old('destinataire', 'tous_parents')), texte: @js(old('message', '')) }">
    @csrf
    @if($errors->any())
        <x-ui.alerte type="erreur">Le message n'est pas parti : vérifiez les champs indiqués.</x-ui.alerte>
    @endif

    <x-ui.section titre="Destinataires" description="Les bulletins publiés et les absences sont déjà signalés automatiquement aux parents : ce formulaire sert aux annonces (réunions, sorties, fermetures…)." :colonnes="1">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach($destinataires as $code => [$libelle, $aide])
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-300 p-3 text-sm has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary-500 dark:border-white/15 dark:has-[:checked]:bg-primary-500/10">
                    <input type="radio" name="destinataire" value="{{ $code }}" x-model="dest" @checked(old('destinataire', 'tous_parents') === $code) class="mt-0.5 h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500">
                    <span><span class="block font-medium text-gray-900 dark:text-white">{{ $libelle }}</span><span class="text-gray-500">{{ $aide }}</span></span>
                </label>
            @endforeach
        </div>
        @error('destinataire')<p class="text-xs font-medium text-red-600">{{ $message }}</p>@enderror

        <div x-show="dest === 'classe'" x-cloak>
            <x-ui.champ label="Classe" nom="classe_id" requis>
                <select id="classe_id" name="classe_id" x-bind:required="dest === 'classe'" x-bind:disabled="dest !== 'classe'" class="{{ Ui::CHAMP }}">
                    <option value="">Choisir…</option>
                    @foreach($classes as $classe)<option value="{{ $classe->id }}" @selected(old('classe_id') == $classe->id)>{{ $classe->nom_complet ?? $classe->nom }}</option>@endforeach
                </select>
            </x-ui.champ>
        </div>
        <div x-show="dest === 'utilisateur'" x-cloak>
            <x-ui.champ label="Personne" nom="user_id" requis>
                <x-ui.choix nom="user_id" :options="$users->mapWithKeys(fn ($u) => [$u->id => $u->name . ' · ' . ($u->hasRole('enseignant') ? 'enseignant' : 'parent')])" :valeur="old('user_id')" texte="Chercher par nom…" />
            </x-ui.champ>
        </div>
    </x-ui.section>

    <x-ui.section titre="Message" description="Un titre court, puis le détail. Le lien est facultatif (une page du site, un formulaire…)." :colonnes="1">
        <fieldset>
            <legend class="{{ Ui::ETIQUETTE }}">Ton</legend>
            <div class="flex flex-wrap gap-2">
                @foreach($types as $code => [$libelle, $pastille])
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-gray-300 px-3 py-1.5 text-sm has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary-500 dark:border-white/15 dark:has-[:checked]:bg-primary-500/10">
                        <input type="radio" name="type" value="{{ $code }}" @checked(old('type', 'info') === $code) class="sr-only">
                        <span class="h-2 w-2 rounded-full {{ $pastille }}" aria-hidden="true"></span>{{ $libelle }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <x-ui.champ label="Titre" nom="titre" requis><input id="titre" name="titre" value="{{ old('titre') }}" required maxlength="255" placeholder="Ex. : Réunion des parents vendredi" class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="Message" nom="message" requis>
            <textarea id="message" name="message" rows="5" required maxlength="1000" x-model="texte" class="{{ Ui::CHAMP }}">{{ old('message') }}</textarea>
            <p class="mt-1 text-right text-xs text-gray-500"><span x-text="texte.length">0</span> / 1000</p>
        </x-ui.champ>
        <x-ui.champ label="Lien" nom="lien"><input id="lien" type="url" name="lien" value="{{ old('lien') }}" placeholder="https://…" class="{{ Ui::CHAMP }}"></x-ui.champ>
    </x-ui.section>

    <x-ui.pied-formulaire>Envoyer le message</x-ui.pied-formulaire>
</form>
@endsection
