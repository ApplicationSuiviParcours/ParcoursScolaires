"""Boutons bleu marine (bg-blue-800/900, devenus primary-900 très foncé) -> bouton principal ;
boutons gris pleins (bg-gray-500…900) -> bouton secondaire. Classes calculées ({{ }}) non touchées."""
import re, sys, pathlib
ATTR = r'(?:[^>{]|\{\{.*?\}\}|\{(?!\{))*?'
TAG = re.compile(r'<(a|button)\b(' + ATTR + r')class="([^"]*)"(' + ATTR + r')>(.*?)</\1>', re.S)
SEC = 'border border-gray-300 bg-white text-gray-700 shadow-sm hover:bg-gray-50 dark:border-white/15 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10'
total = {'principal': 0, 'secondaire': 0}
for f in sorted(pathlib.Path('resources/views').rglob('*.blade.php')):
    if re.search(r'print|pdf|export|emails|layouts/|components/', str(f)): continue
    t = f.read_text()
    def remp(m):
        tag, avant, cls, apres, corps = m.groups()
        if '{{' in cls or '@' in cls or 'text-white' not in cls: return m.group(0)
        cl = cls.split()
        if any(re.fullmatch(r'bg-blue-(800|900)', c) for c in cl):
            genre = 'principal'
            cl = ['bg-primary-600' if re.fullmatch(r'bg-blue-(800|900)', c) else c for c in cl]
            cl = [c for c in cl if not re.fullmatch(r'hover:(bg-\S+|from-\S+|to-\S+)', c)] + ['hover:bg-primary-700']
        elif any(re.fullmatch(r'bg-gray-(500|600|700|800|900)', c) for c in cl):
            genre = 'secondaire'
            cl = [c for c in cl if not re.fullmatch(r'(hover:)?bg-gray-\d+|text-white|(hover:)?shadow-\S+|border(-transparent)?', c)] + SEC.split()
        else:
            return m.group(0)
        cl = ['rounded-full' if re.fullmatch(r'rounded-(lg|xl|2xl|md)', c) else c for c in cl]
        cl = [c for c in cl if not re.fullmatch(r'(sm|md|lg):rounded-(lg|xl|2xl|md)', c)]
        cl = ['shadow-sm' if re.fullmatch(r'shadow(-md|-lg|-xl)?', c) else c for c in cl]
        total[genre] += 1
        return f'<{tag}{avant}class="{" ".join(dict.fromkeys(cl))}"{apres}>{corps}</{tag}>'
    t2 = TAG.sub(remp, t)
    if t2 != t:
        f.write_text(t2)
        if '-v' in sys.argv: print(f)
print(total)
