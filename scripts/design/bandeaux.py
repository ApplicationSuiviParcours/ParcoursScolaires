# Bandeaux foncés en tête des cartes -> en-têtes clairs ; boutons jaunes de validation -> bouton principal.
import re, pathlib
exclus = ('pdf', 'emails', 'documents', 'exports', 'imprimer', 'print', 'livret', 'certificat', 'components/', 'layouts/', 'auth/', 'welcome')
FONCE = re.compile(r'^(?:bg-(?:blue|indigo|purple|primary)-(?:700|800|900|950)|from-(?:blue|indigo|purple)-(?:600|700|800|900)|bg-gradient-to-\S+|via-\S+|to-(?:blue|indigo|purple)-\S+|shadow-\S+)$')
PRINCIPAL = 'inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400'
style = re.compile(r'^(?:(?:hover|focus|active|dark|group-hover|dark:hover|disabled):)*(?:bg-\S+|text-(?:white|xs|sm|base|lg|gray-\S+|yellow-\S+|amber-\S+|blue-\S+)|from-\S+|to-\S+|via-\S+|px-\S+|py-\S+|p-\S+|rounded\S*|font-\S+|shadow\S*|ring\S*|outline\S*|border(?:-\S+)?|transition\S*|duration-\S+|transform|scale-\S+|inline-flex|flex|items-center|justify-center|gap-\S+|space-x-\S+)$')

def fin_div(s, i):
    n = 0
    for t in re.finditer(r'<div\b|</div>', s[i:]):
        n += 1 if t.group().startswith('<div') else -1
        if n == 0: return i + t.end()

def eclaircir(bloc):
    # Textes blancs ou pâles -> gris ; pastilles translucides -> couleur de l'école
    bloc = re.sub(r'\btext-white(?:/\d+)?\b', 'text-gray-900', bloc)
    bloc = re.sub(r'\btext-(?:blue|indigo|purple)-(?:50|100|200|300)(?:/\d+)?\b', 'text-gray-500', bloc)
    bloc = re.sub(r'\bbg-white/(?:10|15|20|25|30)\b', 'bg-primary-50 text-primary-700', bloc)
    bloc = re.sub(r'\bborder-white/\d+\b', 'border-primary-100', bloc)
    bloc = re.sub(r'\bbg-white/(?:5|40|50)\b', 'bg-gray-100', bloc)
    return bloc

stats = {'bandeaux': 0, 'jaunes': 0}
for f in pathlib.Path('resources/views').rglob('*.blade.php'):
    if any(e in str(f) for e in exclus): continue
    s = o = f.read_text()
    pos, sortie = 0, []
    for m in re.finditer(r'<div\b([^>]*)class="([^"]*)"', s):
        if m.start() < pos: continue
        cl = m.group(2).split()
        if not any(re.match(r'^bg-(?:blue|indigo|purple|primary)-(?:700|800|900|950)$|^from-(?:blue|indigo|purple)-(?:600|700|800|900)$', c) for c in cl): continue
        if 'rounded-full' in cl or any(re.match(r'^[wh]-(?:\d|1\d)$', c) for c in cl): continue
        fin = fin_div(s, m.start())
        if not fin: continue
        bloc = s[m.start():fin]
        if not re.search(r'<h[1-4]\b', bloc) or len(bloc) > 6000 or '<table' in bloc or '<form' in bloc: continue
        nouvelles = [c for c in cl if not FONCE.match(c) and c not in ('text-white',)] + ['border-b', 'border-gray-100', 'bg-white']
        tete = s[m.start():m.end()].replace(m.group(2), ' '.join(nouvelles))
        sortie.append(s[pos:m.start()] + eclaircir(tete + bloc[m.end() - m.start():]))
        pos = fin
        stats['bandeaux'] += 1
    sortie.append(s[pos:]); s = ''.join(sortie)
    def jaune(m):
        cl = m.group(2).split()
        if not any(re.match(r'^bg-(?:yellow|amber)-(?:400|500|600)$', c) for c in cl): return m.group(0)
        if not any(c.startswith('px-') for c in cl): return m.group(0)
        stats['jaunes'] += 1
        return m.group(1) + ' '.join([c for c in cl if not style.match(c)] + [PRINCIPAL]) + m.group(3)
    s = re.sub(r'(<(?:button|a)\b[^>]*class=")([^"]*)(")', jaune, s)
    if s != o: f.write_text(s)
print(stats)
