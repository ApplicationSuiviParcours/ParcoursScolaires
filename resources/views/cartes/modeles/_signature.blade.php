{{-- Cadre de la signature et du cachet de l'école. --}}
<div class="abs centre" style="left: {{ $x }}mm; top: {{ $y }}mm; width: {{ $l }}mm; height: {{ $h }}mm; background: {{ $fondSignature ?? '#f3f4f6' }};">
    <div style="font-size: 4.3pt; color: #6b7280; padding-top: 0.7mm;">{{ \Illuminate\Support\Str::limit($ecole->responsable_titre ?: 'Signature et cachet', 30) }}</div>
    @if ($signature)<img src="{{ $signature }}" alt="" style="height: {{ $h - 5 }}mm; max-width: {{ $l / 2 - 1 }}mm; margin-top: 0.3mm;">@endif
    @if ($cachet)<img src="{{ $cachet }}" alt="" style="height: {{ $h - 5 }}mm; max-width: {{ $l / 2 - 1 }}mm; margin-top: 0.3mm;">@endif
</div>
