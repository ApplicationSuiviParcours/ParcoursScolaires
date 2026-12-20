{{-- Signature, cachet et nom du responsable. Sans image, la place reste libre pour signer à la main. --}}
@php
    $signature = $ecole->image('signature');
    $cachet = $ecole->image('cachet');
    $hauteur = $hauteur ?? 60;
@endphp
<div style="height:{{ $hauteur }}px; margin:4px 0; text-align:center;">
    @if($signature)<img src="{{ $signature }}" alt="Signature" style="max-height:{{ $hauteur }}px; max-width:{{ $hauteur * 1.7 }}px; display:inline-block; vertical-align:middle;">@endif
    @if($cachet)<img src="{{ $cachet }}" alt="Cachet" style="max-height:{{ $hauteur }}px; max-width:{{ $hauteur * 1.4 }}px; display:inline-block; vertical-align:middle;">@endif
</div>
@if($ecole->responsable_nom)<div style="text-align:center; font-weight:bold;">{{ $ecole->responsable_nom }}</div>@endif
