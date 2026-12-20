<!DOCTYPE html>
<html lang="fr">
<body style="font-family: Arial, sans-serif; color: #111; line-height: 1.5; max-width: 600px; margin: 0 auto; padding: 16px;">
    <h1 style="font-size: 18px;">{{ $ecole }}</h1>
    <p>Bonjour,</p>
    <p>Des frais de scolarité de <strong>{{ $eleve }}</strong> ont dépassé leur date limite :</p>
    <table style="width: 100%; border-collapse: collapse;">
        @foreach($lignes as $l)<tr><td style="border-bottom: 1px solid #ddd; padding: 8px 0;">{{ $l['libelle'] }}<br><small>Date limite : {{ $l['date'] }}</small></td><td style="border-bottom: 1px solid #ddd; padding: 8px 0; text-align: right;">{{ $l['reste'] }}</td></tr>@endforeach
        <tr><td style="padding: 8px 0;"><strong>Reste à régler</strong></td><td style="padding: 8px 0; text-align: right;"><strong>{{ $total }}</strong></td></tr>
    </table>
    <p>Si vous avez déjà payé, présentez votre reçu au service comptable de l'école.</p>
    @if($contact)<p>Contact : {{ $contact }}</p>@endif
</body>
</html>
