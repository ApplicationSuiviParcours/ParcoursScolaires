"""Boutons pleins verts / rouges / gris foncés -> style principal de l'école (pilule).
Le rouge reste pour les actions qui suppriment. Les classes calculées ({{ … ? … }}) ne sont pas touchées."""
import re, sys, pathlib
ATTR = r'(?:[^>{]|\{\{.*?\}\}|\{(?!\{))*?'
TAG = re.compile(r'<(a|button)\b(' + ATTR + r')class="([^"]*)"(' + ATTR + r')>(.*?)</\1>', re.S)
PLEIN = re.compile(r'\bbg-(green|emerald|red|gray-800|gray-900|indigo|purple|teal|orange)-?(500|600|700|800|900)?\b')
DETRUIT = re.compile(r'supprim|effac|vider|retir|désactiv|delete|destroy|révoqu|rejet|refus|annulation', re.I)
total = fichiers = 0
for f in sorted(pathlib.Path('resources/views').rglob('*.blade.php')):
    if re.search(r'print|pdf|export|emails', str(f)): continue
    t = f.read_text()
    def remp(m):
        global total
        tag, avant, cls, apres, corps = m.groups()
        if '{{' in cls or '@' in cls: return m.group(0)
        fond = re.search(r'(?<![\w:-])bg-(green|emerald|red|gray-800|gray-900|indigo|purple|teal|orange)-(500|600|700|800|900)(?![\w/])', cls)
        if not fond or 'text-white' not in cls: return m.group(0)
        if fond.group(1) == 'red' and DETRUIT.search(corps + avant + apres): return m.group(0)
        c = re.sub(r'(?<![\w:-])(hover:|focus:)?bg-(green|emerald|red|gray-800|gray-900|indigo|purple|teal|orange)-(500|600|700|800|900)(?![\w/])', lambda x: (x.group(1) or '') + ('bg-primary-700' if x.group(1) else 'bg-primary-600'), cls)
        c = re.sub(r'(?<![\w:-])(focus:)?ring-(green|emerald|red|indigo|purple)-(\d+)', lambda x: (x.group(1) or '') + 'ring-primary-500', c)
        c = re.sub(r'(?<![\w:-])rounded-(lg|xl|2xl)(?![\w-])', 'rounded-full', c)
        c = re.sub(r'\s(?:sm|md|lg|xl):rounded-(?:lg|xl|2xl)(?![\w-])', '', c)
        c = re.sub(r'(?<![\w:-])shadow-(md|lg|xl)(?![\w-])', 'shadow-sm', c)
        if c == cls: return m.group(0)
        total += 1
        return f'<{tag}{avant}class="{c}"{apres}>{corps}</{tag}>'
    t2 = TAG.sub(remp, t)
    if t2 != t:
        f.write_text(t2); fichiers += 1
        if '-v' in sys.argv: print(f)
print(total, 'boutons dans', fichiers, 'fichiers')
