"""Bandeau bleu foncé en tête des fiches (élève, classe, enseignant, utilisateur) -> bandeau clair.
Usage : python3 scripts/design/bandeaux-fiches.py fichier…"""
import re, sys, pathlib
sys.path.insert(0, str(pathlib.Path(__file__).parent))
FONCE = re.compile(r'^(?:bg-(?:blue|indigo|purple|primary)-(?:700|800|900|950)|from-\S+|via-\S+|to-\S+|bg-gradient-to-\S+|shadow-\S+|text-white)$')

def fin_div(s, i):
    n = 0
    for t in re.finditer(r'<div\b|</div>', s[i:]):
        n += 1 if t.group().startswith('<div') else -1
        if n == 0: return i + t.end()

def eclaircir(bloc):
    # décor translucide inutile sur fond clair
    bloc = re.sub(r'\s*<div class="absolute inset-0 bg-gradient-to-r from-white/10 to-transparent"></div>', '', bloc)
    bloc = re.sub(r'\btext-white/(?:[5-9]\d)\b', 'text-gray-500', bloc)
    bloc = re.sub(r'\btext-white(?:/\d+)?\b', 'text-gray-900', bloc)
    bloc = re.sub(r'\btext-(?:blue|indigo|purple|yellow|amber)-(?:50|100|200|300)(?:/\d+)?\b', 'text-gray-500', bloc)
    bloc = re.sub(r'\bbg-white/(?:10|15|20|25|30)\b', 'bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300', bloc)
    bloc = re.sub(r'\bhover:bg-white/(?:20|25|30|40)\b', 'hover:bg-primary-100', bloc)
    bloc = re.sub(r'\bborder-white/\d+\b', 'border-primary-100', bloc)
    bloc = re.sub(r'\bbg-white/(?:5|40|50)\b', 'bg-gray-100', bloc)
    # avatar plein foncé -> pastille couleur de l'école
    bloc = re.sub(r'\bbg-blue-900( flex items-center justify-center) text-gray-900\b', r'bg-primary-50\1 text-primary-700', bloc)
    bloc = re.sub(r'\btext-yellow-(?:400|500)\b', 'text-primary-600', bloc)
    return bloc

for f in sys.argv[1:]:
    p = pathlib.Path(f); s = p.read_text()
    debut = s.index("@section('content')")
    m = re.compile(r'<div\b[^>]*class="([^"]*\bbg-blue-900\b[^"]*)"').search(s, debut)
    fin = fin_div(s, m.start())
    cl = [c for c in m.group(1).split() if not FONCE.match(c)] + ['border-b', 'border-gray-100', 'bg-white', 'dark:border-white/10', 'dark:bg-gray-900']
    tete = s[m.start():m.end()].replace(m.group(1), ' '.join(cl))
    s = s[:m.start()] + eclaircir(tete + s[m.end():fin]) + s[fin:]
    p.write_text(s); print(f, fin - m.start(), 'caractères')
