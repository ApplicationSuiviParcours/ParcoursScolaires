{{-- En-tête à trois colonnes des bulletins et feuilles officielles. Tableau et styles en ligne : rendu identique à l'écran et en PDF. --}}
@php
    $logo = $ecole->image('logo');
    $tutelle = array_filter(array_map('trim', explode("\n", (string) $ecole->tutelle)));
@endphp
<table style="width:100%; border-collapse:collapse; border-bottom:2px solid #333; margin-bottom:8px;">
    <tr>
        <td style="width:36%; border:none; padding:0 0 8px; vertical-align:top; text-align:left; line-height:1.5;">
            @if($ecole->pays)<strong>{{ $ecole->pays }}</strong><br>@endif
            @foreach($tutelle as $ligne){{ $ligne }}@if(!$loop->last)<br>@endif @endforeach
        </td>
        <td style="width:20%; border:none; padding:0 6px 8px; vertical-align:middle; text-align:center;">
            @if($logo)
                <img src="{{ $logo }}" alt="Logo" style="max-height:70px; max-width:110px; display:inline-block;">
            @elseif($ecole->sigle)
                <strong style="font-size:14px; color:#1e3a5f;">{{ $ecole->sigle }}</strong>
            @endif
        </td>
        <td style="width:44%; border:none; padding:0 0 8px; vertical-align:top; text-align:right; line-height:1.5;">
            <strong style="font-size:13px; text-transform:uppercase; color:#1e3a5f;">{{ $ecole->nom }}</strong><br>
            @if($ecole->devise)<em>{{ $ecole->devise }}</em><br>@endif
            @include('documents.coordonnees', ['separateur' => '<br>'])
        </td>
    </tr>
</table>
