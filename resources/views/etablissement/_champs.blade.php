{{-- Identité de l'école : formulaire commun au super administrateur et à l'administrateur. --}}
@php
    $champ = 'w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white';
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
    <div class="{{ $large ? 'sm:col-span-2' : '' }}">
        <label for="{{ $nom }}" class="block mb-1 text-sm font-semibold text-gray-700">{{ $libelle }} @if($requis)<span class="text-red-600">*</span>@endif</label>
        <input id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}" value="{{ old($nom, $etablissement->$nom) }}" @required($requis) class="{{ $champ }}">
        @if($aide)<p class="mt-1 text-xs text-gray-600">{{ $aide }}</p>@endif
        @error($nom)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
@endforeach

<div>
    <label for="type" class="block mb-1 text-sm font-semibold text-gray-700">Type <span class="text-red-600">*</span></label>
    <select id="type" name="type" required class="{{ $champ }}">
        @foreach(\App\Models\Etablissement::TYPES as $valeur => $libelle)
            <option value="{{ $valeur }}" @selected(old('type', $etablissement->type) === $valeur)>{{ $libelle }}</option>
        @endforeach
    </select>
    @error('type')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>

<div class="sm:col-span-2">
    <label for="tutelle" class="block mb-1 text-sm font-semibold text-gray-700">Autorité de tutelle</label>
    <textarea id="tutelle" name="tutelle" rows="3" class="{{ $champ }}">{{ old('tutelle', $etablissement->tutelle) }}</textarea>
    <p class="mt-1 text-xs text-gray-600">Ministère et direction, une ligne par service. Ce texte est imprimé en haut à gauche des bulletins.</p>
    @error('tutelle')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
