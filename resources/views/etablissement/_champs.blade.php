{{-- Identité de l'école : formulaire commun au super administrateur et à l'administrateur. --}}
@php
    $champ = \App\Support\Ui::CHAMP;
    $champs = [
        ['nom', 'Nom', 'text', true, '', true],
        ['sigle', 'Sigle', 'text', false, 'Exemple : CSM. Il remplace le logo tant que celui-ci manque.', false],
        ['devise', 'Devise de l\'école', 'text', false, 'Exemple : Excellence - Discipline - Succès', false],
        ['adresse', 'Adresse', 'text', false, '', false],
        ['ville', 'Ville', 'text', false, 'Utilisée pour « Fait à … » sur les certificats.', false],
        ['boite_postale', 'Boîte postale', 'text', false, '', false],
        ['telephone', 'Téléphone', 'tel', false, '', false],
        ['email', 'E-mail', 'email', false, '', false],
        ['site_web', 'Site web', 'url', false, 'Exemple : https://monecole.com', false],
        ['numero_autorisation', 'Numéro d\'autorisation', 'text', false, '', false],
        ['pays', 'Mention du pays', 'text', false, 'Telle qu\'elle doit être imprimée. Exemple : République du Congo', false],
        ['responsable_nom', 'Nom du responsable', 'text', false, 'La personne qui signe les documents.', false],
        ['responsable_titre', 'Titre du responsable', 'text', false, 'Exemple : La Directrice', false],
    ];
@endphp

@foreach($champs as [$nom, $libelle, $type, $requis, $aide, $large])
    <x-ui.champ :label="$libelle" :nom="$nom" :requis="$requis" :aide="$aide ?: null" :class="$large ? 'sm:col-span-full' : ''">
        <input id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}" value="{{ old($nom, $etablissement->$nom) }}" @required($requis) class="{{ $champ }}">
    </x-ui.champ>
@endforeach

<x-ui.champ label="Type" nom="type" requis>
    <select id="type" name="type" required class="{{ $champ }}">
        @foreach(\App\Models\Etablissement::TYPES as $valeur => $libelle)
            <option value="{{ $valeur }}" @selected(old('type', $etablissement->type) === $valeur)>{{ $libelle }}</option>
        @endforeach
    </select>
</x-ui.champ>

<x-ui.champ label="Autorité de tutelle" nom="tutelle" aide="Ministère et direction, une ligne par service. Ce texte est imprimé en haut à gauche des bulletins." class="sm:col-span-full">
    <textarea id="tutelle" name="tutelle" rows="3" class="{{ $champ }}">{{ old('tutelle', $etablissement->tutelle) }}</textarea>
</x-ui.champ>

{{-- Couleur de l'interface : chaque école retrouve sa couleur dans l'application web. --}}
@php
    $couleurActuelle = old('couleur', $etablissement->couleur) ?: \App\Support\Palette::DEFAUT;
    $suggestions = ['#1e40af' => 'Bleu', '#0f766e' => 'Vert d\'eau', '#15803d' => 'Vert', '#b91c1c' => 'Rouge', '#9d174d' => 'Bordeaux', '#7c3aed' => 'Violet', '#c2410c' => 'Orange', '#a16207' => 'Ocre', '#334155' => 'Ardoise'];
@endphp
<div class="sm:col-span-full" x-data="{ couleur: @js($couleurActuelle) }">
    <label for="couleur" class="{{ \App\Support\Ui::ETIQUETTE }}">Couleur de l'école</label>
    <div class="flex flex-wrap items-center gap-3">
        <input type="color" x-model="couleur" aria-label="Choisir la couleur" class="h-10 w-14 cursor-pointer rounded-lg border border-gray-300 bg-white p-1 dark:border-white/15 dark:bg-white/5">
        <input id="couleur" name="couleur" type="text" x-model="couleur" maxlength="7" pattern="#[0-9a-fA-F]{6}" class="w-32 rounded-lg border border-gray-300 bg-white px-3 py-2.5 font-mono text-sm text-gray-900 dark:border-white/15 dark:bg-white/5 dark:text-white">
        <div class="flex flex-wrap gap-1.5" role="group" aria-label="Couleurs proposées">
            @foreach($suggestions as $hex => $nomCouleur)
                <button type="button" @click="couleur = @js($hex)" title="{{ $nomCouleur }}" aria-label="{{ $nomCouleur }}"
                        class="h-7 w-7 rounded-full border-2 border-white ring-1 ring-gray-300" style="background: {{ $hex }}"
                        :class="couleur.toLowerCase() === @js($hex) && 'ring-2 ring-gray-900'"></button>
            @endforeach
        </div>
    </div>
    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Le menu, les boutons et les liens de l'application web prennent cette couleur, pour tous les comptes de l'école. Les nuances claires et foncées sont calculées pour rester lisibles.</p>
    @error('couleur')<p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
</div>
