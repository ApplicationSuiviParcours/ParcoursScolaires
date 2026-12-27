<p>Nouvelle demande de démonstration envoyée depuis le site.</p>
<table cellpadding="4">
    <tr><td><strong>Nom</strong></td><td>{{ $demande->nom }}@if($demande->fonction) ({{ $demande->fonction }})@endif</td></tr>
    <tr><td><strong>École</strong></td><td>{{ $demande->ecole }}</td></tr>
    <tr><td><strong>Lieu</strong></td><td>{{ collect([$demande->ville, $demande->pays])->filter()->implode(', ') }}</td></tr>
    @if($demande->effectif_libelle)<tr><td><strong>Effectif</strong></td><td>{{ $demande->effectif_libelle }}</td></tr>@endif
    <tr><td><strong>Téléphone</strong></td><td>{{ $demande->telephone }}</td></tr>
    @if($demande->email)<tr><td><strong>E-mail</strong></td><td>{{ $demande->email }}</td></tr>@endif
</table>
@if($demande->message)
<p><strong>Message :</strong><br>{!! nl2br(e($demande->message)) !!}</p>
@endif
<p><a href="{{ route('plateforme.demandes') }}">Voir toutes les demandes</a></p>
