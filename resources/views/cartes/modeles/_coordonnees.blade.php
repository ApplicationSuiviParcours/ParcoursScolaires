{{-- Adresse, lieu et téléphone de l'école. --}}
<div class="abs texte {{ $classe ?? '' }}" style="left: {{ $x }}mm; top: {{ $y }}mm; width: {{ $l }}mm; {{ $style ?? '' }}">
    @if ($ecole->adresse){{ \Illuminate\Support\Str::limit($ecole->adresse, 55) }}<br>@endif
    @if ($lieu){{ \Illuminate\Support\Str::limit($lieu, 55) }}<br>@endif
    @if ($ecole->telephone)Tél. {{ $ecole->telephone }}@endif
</div>
