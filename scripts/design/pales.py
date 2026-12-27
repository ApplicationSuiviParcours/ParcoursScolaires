"""Texte pâle laissé dans les en-têtes de cartes éclaircis (hors @section('header'))."""
import re, sys, pathlib
PALE = re.compile(r'\btext-(?:green|emerald|teal|cyan|yellow|amber|blue|indigo|purple|violet|red|orange|rose|pink|sky)-(?:50|100|200)(?:/\d+)?\b|\btext-white/\d+\b')
total = fichiers = 0
for f in pathlib.Path('resources/views').rglob('*.blade.php'):
    lignes = f.read_text().split('\n'); dans = False; n = 0; avant = None
    for i, l in enumerate(lignes):
        if re.search(r"@section\('header'\)", l): dans = True
        if dans:
            if '@endsection' in l or '@stop' in l: dans = False
            continue
        if re.search(r'\bbg-(?:gradient|\w+-(?:[6-9]00|950))\b|from-\w+-[5-9]00', l):
            continue  # fond encore sombre sur la ligne : on n'y touche pas
        nl = PALE.sub('text-gray-500', l)
        # icône dans le carré clair : couleur de l'école
        if 'bg-primary-50 text-primary-700' in (avant or '') and '<svg' in l:
            nl = nl.replace(' text-gray-900"', '"').replace('text-gray-900 ', '')
        nl = nl.replace('bg-primary-50 text-primary-700 backdrop-blur-lg', 'bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300')
        if nl != l: lignes[i] = nl; n += 1
        avant = l
    if n: f.write_text('\n'.join(lignes)); total += n; fichiers += 1
print(total, 'lignes,', fichiers, 'fichiers')
