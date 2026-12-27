# Passe sobre sur les pages : en-têtes de tableaux clairs, boutons principaux à la couleur de l'école.
import re, pathlib, sys
racine = pathlib.Path('resources/views')
exclus = ('pdf', 'emails', 'documents', 'exports', 'imprimer', 'print', 'livret', 'certificat', 'auth/')
FONCES = r'bg-(?:blue|indigo|purple)-(?:700|800|900|950)'
PRINCIPAL = 'inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400'
style = re.compile(r'^(?:(?:hover|focus|active|dark|focus-visible|disabled|group-hover|dark:hover):)*(?:bg-\S+|text-(?:white|xs|sm|base|lg|\[\S+\]|gray-\S+|blue-\S+)|from-\S+|to-\S+|via-\S+|px-\S+|py-\S+|p-\S+|rounded\S*|font-\S+|shadow\S*|ring\S*|outline\S*|border(?:-\S+)?|transition\S*|duration-\S+|ease-\S+|transform|scale-\S+|-?translate-\S+|inline-flex|flex|items-center|justify-center|gap-\S+|space-x-\S+|tracking-\S+|uppercase|leading-\S+|cursor-pointer|btn-ripple)$')
stats = {'thead': 0, 'boutons': 0, 'apostrophes': 0}
for f in racine.rglob('*.blade.php'):
    if any(e in str(f) for e in exclus): continue
    s = o = f.read_text()
    # 1. En-têtes de tableaux : fond clair, texte gris
    def thead(m):
        t = re.sub(FONCES + r'|bg-gradient-to-\S+|from-\S+|to-\S+|via-\S+', '', m.group(0))
        t = re.sub(r'\btext-white\b|\btext-blue-\d+\b', 'text-gray-500', t)
        t = re.sub(r'class="', 'class="bg-gray-50 ', t, count=1) if 'bg-gray-50' not in t else t
        stats['thead'] += 1
        return re.sub(r'\s+"', '"', re.sub(r' {2,}', ' ', t))
    s = re.sub(r'<thead\b[^>]*class="[^"]*(?:' + FONCES + r'|from-blue)[^"]*"[^>]*>', thead, s)
    s = re.sub(r'(<thead\b[^>]*>\s*<tr\b[^>]*class=")([^"]*(?:' + FONCES + r'|from-blue)[^"]*)(")',
               lambda m: (stats.__setitem__('thead', stats['thead'] + 1) or '') + m.group(1) + re.sub(r'\s+', ' ', re.sub(FONCES + r'|bg-gradient-to-\S+|from-\S+|to-\S+|via-\S+', '', m.group(2)).replace('text-white', 'text-gray-500')).strip() + ' bg-gray-50' + m.group(3), s)
    # Cellules d'en-tête restées en blanc
    s = re.sub(r'(<th\b[^>]*class="[^"]*)\btext-white\b', r'\1text-gray-500', s)
    # 2. Boutons principaux foncés -> bouton principal standard
    def bouton(m):
        classes = m.group(2).split()
        if not any(re.match(FONCES + '$', c) for c in classes): return m.group(0)
        if any(c in ('w-8', 'w-9', 'w-10', 'h-8', 'h-9', 'h-10', 'rounded-full') for c in classes) and not any(c.startswith('px-') for c in classes): return m.group(0)
        gardees = [c for c in classes if not style.match(c)]
        stats['boutons'] += 1
        return m.group(1) + ' '.join(gardees + [PRINCIPAL]) + m.group(3)
    s = re.sub(r'(<(?:button|a)\b[^>]*class=")([^"]*)(")', bouton, s)
    # 3. Apostrophes doublement échappées dans les libellés des cartes
    n = s.count('&#x27;')
    s = re.sub(r'(<x-ui\.stat\b[^>]*?)&#x27;', lambda m: m.group(1) + "'", s)
    while re.search(r'(<x-ui\.stat\b[^>]*?)&#x27;', s): s = re.sub(r'(<x-ui\.stat\b[^>]*?)&#x27;', lambda m: m.group(1) + "'", s)
    stats['apostrophes'] += n - s.count('&#x27;')
    if s != o: f.write_text(s)
print(stats)
