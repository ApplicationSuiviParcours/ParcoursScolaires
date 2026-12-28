{{-- Styles communs aux cartes ($L × $H mm), puis ceux du modèle choisi. --}}
    .carte { position: absolute; width: {{ $L }}mm; height: {{ $H }}mm; overflow: hidden; outline: 0.2mm dashed #d1d5db; background: #ffffff; }
    .abs { position: absolute; }
    .fond { left: 0; top: 0; width: {{ $L }}mm; height: {{ $H }}mm; }
    .centre { text-align: center; }
    .blanc { color: #ffffff; }
    .initiales-ronde { text-align: center; font-weight: bold; font-size: 15pt; color: #9ca3af; }
    .lib { font-size: 4.6pt; color: #6b7280; text-transform: uppercase; letter-spacing: 0.2mm; }
    .val { font-size: 6.6pt; font-weight: bold; }
    @include('cartes.modeles.' . $modele, ['face' => 'style'])
