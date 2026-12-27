"""Retire des <style> des pages (layout app) les règles qui visent des éléments ou des classes
utilitaires communs (*, body, a, button, .text-sm, .px-4, .rounded-full…) : elles déforment
le menu et la barre du haut. Garde les règles propres à la page (#id, classes maison),
les @keyframes et les @media print."""
import re, sys, pathlib

ELEM = r'(?:\*|html|body|a|button|input|select|textarea|h[1-6]|p|table|thead|tbody|tr|td|th|img|svg|label|span|div|ul|li|header|footer|nav|aside|main|option)'
UTIL = (r'\.(?:container|text|bg|p[xytrbl]?|m[xytrbl]?|-m[xytrbl]?|rounded|shadow|transition|duration|ease|flex|grid|gap|space|w|h|min|max|overflow|whitespace|'
        r'break|border|block|inline|hidden|truncate|font|leading|tracking|opacity|transform|scale|translate|z|inset|top|bottom|left|right|relative|absolute|fixed|sticky|'
        r'items|justify|self|content|col|row|order|group|ring|outline|backdrop|filter|blur|animate|cursor|select|object|aspect|sm|md|lg|xl|2xl|hover|focus|dark)'
        r'(?:[-\\][\w\\:\-\[\]\/\.%]*)?')
PSEUDO = r'(?::{1,2}[\w-]+(?:\([^)]*\))?)*'
ATTR = r'(?:\[[^\]]*\])*'
SIMPLE = re.compile(rf'^(?:(?:{ELEM}|{UTIL}){ATTR}{PSEUDO})(?:(?:\s+|\s*>\s*)(?:{ELEM}|{UTIL}){ATTR}{PSEUDO})*$')

def global_(selecteurs):
    morceaux = [s.strip() for s in selecteurs.split(',') if s.strip()]
    return morceaux and all(SIMPLE.match(m) for m in morceaux)

def blocs(css):
    """Découpe en (prélude, corps|None, texte brut) en respectant les accolades."""
    i, n, out = 0, len(css), []
    while i < n:
        j = css.find('{', i)
        if j < 0: out.append((None, None, css[i:])); break
        k, prof = j + 1, 1
        while k < n and prof:
            prof += {'{': 1, '}': -1}.get(css[k], 0); k += 1
        out.append((css[i:j], css[j+1:k-1], css[i:k])); i = k
    return out

def nettoyer(css):
    res, retire = [], 0
    for prelude, corps, brut in blocs(css):
        if prelude is None: res.append(brut); continue
        p = re.sub(r'/\*.*?\*/', '', prelude, flags=re.S).strip()
        if p.startswith('@keyframes') or p.startswith('@-webkit-keyframes') or re.match(r'@media\s+print', p) or p.startswith('@font-face'):
            res.append(brut); continue
        if p.startswith('@media') or p.startswith('@supports'):
            dedans, r = nettoyer(corps); retire += r
            if re.sub(r'/\*.*?\*/', '', dedans, flags=re.S).strip():
                res.append(prelude + '{' + dedans + '}')
            continue
        if global_(p): retire += 1; continue
        res.append(brut)
    return ''.join(res), retire

total = fichiers = 0
for f in sorted(pathlib.Path('resources/views').rglob('*.blade.php')):
    t = f.read_text()
    if "@extends('layouts.app')" not in t or re.search(r'print|pdf|export', str(f)): continue
    def remp(m):
        global total
        css, r = nettoyer(m.group(2)); total += r
        return '' if not re.sub(r'/\*.*?\*/', '', css, flags=re.S).strip() else m.group(1) + css + m.group(3)
    t2 = re.sub(r'(<style[^>]*>)(.*?)(</style>)', remp, t, flags=re.S)
    if t2 != t:
        f.write_text(t2); fichiers += 1
        if '-v' in sys.argv: print(f)
print(total, 'règles retirées dans', fichiers, 'fichiers')
