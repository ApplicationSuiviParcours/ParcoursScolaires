{{-- Styles communs aux cartes ($L × $H mm, fond perdu $P mm autour), puis ceux du modèle choisi. --}}
    .carte { position: absolute; width: {{ $L }}mm; height: {{ $H }}mm; }
    .abs { position: absolute; }
    .fond { left: -{{ $P }}mm; top: -{{ $P }}mm; width: {{ $L + 2 * $P }}mm; height: {{ $H + 2 * $P }}mm; }
    .centre { text-align: center; }
    .blanc { color: #ffffff; }
    .initiales-ronde { text-align: center; font-weight: bold; font-size: 15pt; color: #9ca3af; }
    .lib { font-size: 5.2pt; color: #4b5563; text-transform: uppercase; letter-spacing: 0.2mm; }
    .lib-blanc { font-size: 5.2pt; color: #ffffff; text-transform: uppercase; letter-spacing: 0.2mm; }
    .val { font-size: 7pt; font-weight: bold; }
    .mention { font-size: 5.2pt; color: #4b5563; }
    .texte { font-size: 5.6pt; line-height: 1.4; color: #1f2937; }
    @include('cartes.modeles.' . $modele, ['face' => 'style'])
