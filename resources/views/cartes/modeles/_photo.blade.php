{{-- Photo ronde de l'élève (déjà découpée en cercle), ou ses initiales. --}}
<div class="abs" style="left: {{ $x }}mm; top: {{ $y }}mm; width: {{ $d }}mm; height: {{ $d }}mm;">
    @if ($carte['photo_ronde'])
        <img src="{{ $carte['photo_ronde'] }}" alt="" style="width: {{ $d }}mm; height: {{ $d }}mm;">
    @else
        <div class="initiales-ronde" style="padding-top: {{ $d / 2 - 3 }}mm;">{{ $carte['initiales'] }}</div>
    @endif
</div>
