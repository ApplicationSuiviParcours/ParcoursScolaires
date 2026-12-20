{{-- En-tête compact des listes et fiches. --}}
@php $logo = $ecole->image('logo'); @endphp
<table style="width:100%; border-collapse:collapse; margin:0 0 14px;">
    <tr style="background:none;">
        @if($logo)
            <td style="width:80px; border:none; padding:0 10px 0 0; vertical-align:middle; text-align:left; background:none;">
                <img src="{{ $logo }}" alt="Logo" style="max-height:60px; max-width:80px;">
            </td>
        @endif
        <td style="border:none; padding:0; vertical-align:middle; text-align:left; background:none; color:#111; font-size:10px; line-height:1.5;">
            <strong style="font-size:15px;">{{ $ecole->nom }}</strong><br>
            @if($ecole->devise)<em>{{ $ecole->devise }}</em><br>@endif
            @include('documents.coordonnees')
        </td>
    </tr>
</table>
