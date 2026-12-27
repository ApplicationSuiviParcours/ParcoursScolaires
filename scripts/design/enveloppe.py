# Retire les marges et la largeur maximale en trop du premier bloc de chaque page (le cadre les fournit déjà).
import re, sys, pathlib
racine = pathlib.Path('resources/views')
inutiles = re.compile(r'^(?:(?:sm|md|lg|xl|2xl):)?(?:p|px|py|pt|pb|pl|pr)-\S+$|^max-w-(?:7xl|6xl|full|screen-\S+|none)$|^container$|^min-h-screen$|^(?:dark:)?bg-gray-(?:50|100)(?:/\d+)?$|^dark:bg-gray-(?:900|800)\S*$|^bg-transparent$')
changees = 0
for f in racine.rglob('*.blade.php'):
    s = f.read_text()
    if "@extends('layouts.app')" not in s:
        continue
    m = re.search(r"@section\('content'\)\s*(?:\{\{--.*?--\}\}\s*)*(<div\b[^>]*\bclass=\"([^\"]*)\")", s, re.S)
    if not m:
        continue
    classes = m.group(2).split()
    gardees = [c for c in classes if not inutiles.match(c)]
    # Sans largeur maximale restante, le centrage n'a plus d'effet
    if not any(c.startswith('max-w-') for c in gardees):
        gardees = [c for c in gardees if c != 'mx-auto']
    if gardees == classes:
        continue
    debut, fin = m.span(2)
    s = s[:debut] + ' '.join(gardees) + s[fin:]
    f.write_text(s)
    changees += 1
    if '-v' in sys.argv:
        print(f, '|', ' '.join(classes), '=>', ' '.join(gardees))
print(changees, 'pages')
