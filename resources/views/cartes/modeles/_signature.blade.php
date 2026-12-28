{{-- Signature et cachet de l'école, sans cadre, avec leur légende en dessous. --}}
<div class="abs centre" style="left: {{ $x }}mm; top: {{ $y }}mm; width: {{ $l }}mm;">
    <div style="height: {{ $h }}mm;">
        @if ($signature)<img src="{{ $signature }}" alt="" style="height: {{ $h }}mm; max-width: {{ $l / 2 - 0.5 }}mm;">@endif
        @if ($cachet)<img src="{{ $cachet }}" alt="" style="height: {{ $h }}mm; max-width: {{ $l / 2 - 0.5 }}mm;">@endif
    </div>
    <div class="mention" style="padding-top: 0.6mm; color: {{ $couleurLegende ?? '#4b5563' }};">{{ \Illuminate\Support\Str::limit($ecole->responsable_titre ?: 'Signature et cachet', 30) }}</div>
</div>
