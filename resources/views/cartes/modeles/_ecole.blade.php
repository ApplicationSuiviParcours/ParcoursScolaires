{{-- Nom de l'école, à une taille qui le fait tenir sur une ligne quand c'est possible. --}}
@php $taille = \App\Support\TexteCarte::taille($ecole->nom, $l, $max ?? 6.6, $min ?? 5); @endphp
<div class="abs {{ $classe ?? '' }}" style="left: {{ $x }}mm; top: {{ $y }}mm; width: {{ $l }}mm; font-size: {{ $taille }}pt; font-weight: bold; line-height: 1.2; {{ $style ?? '' }}">{{ \Illuminate\Support\Str::limit($ecole->nom, 70) }}</div>
