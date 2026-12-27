# Remplace les anciennes cartes de chiffres (bordure de couleur à gauche, libellé, nombre, icône)
# par <x-ui.stat>. Usage : python3 cartes-chiffres.py [--ecrire] fichiers…
import re, sys, html

def bloc_div(s, debut):
    """Fin du <div> équilibré qui commence à debut."""
    i, n = debut, 0
    for m in re.finditer(r'<div\b|</div>', s[debut:]):
        n += 1 if m.group().startswith('<div') else -1
        if n == 0:
            return debut + m.end()
    return None

def texte(fragment):
    t = re.sub(r'<svg.*?</svg>', '', fragment, flags=re.S)
    t = re.sub(r'<[^>]+>', ' ', t)
    return re.sub(r'\s+', ' ', html.unescape(t)).strip()

def expression(t):
    """« {{ $a }} % » -> PHP : ($a) . ' %'. None si ce n'est pas convertible sûrement."""
    morceaux = re.split(r'(\{\{.*?\}\})', t)
    php = []
    for m in morceaux:
        if not m.strip():
            if m: php.append(repr(m).replace('"', "'")) if False else php.append("' '")
            continue
        if m.startswith('{{'):
            php.append('(' + m[2:-2].strip() + ')')
        else:
            if '@' in m or '{' in m: return None
            php.append("'" + m.replace("\\", "\\\\").replace("'", "\\'") + "'")
    php = [p for p in php if p != "' '" ] if len([p for p in php if p != "' '"]) == 1 else php
    return ' . '.join(php) if php else None

def convertir(s, nom):
    sortie, pos, nb = [], 0, 0
    premier_de_grille = set()
    for m in re.finditer(r'<div\b[^>]*class="([^"]*)"[^>]*>', s):
        if m.start() < pos: continue
        cl = m.group(1).split()
        if not ('border-l-4' in cl and 'bg-white' in cl): continue
        fin = bloc_div(s, m.start())
        if not fin: continue
        corps = s[m.end():fin]
        calculs = ''.join(re.findall(r'[ \t]*@php\b.*?@endphp\n?', corps, re.S))
        corps_sans = re.sub(r'@php\b.*?@endphp', '', corps, flags=re.S)
        if re.search(r'<(table|form|a|button|ul|canvas)\b|@(if|foreach|for|php)\b', corps_sans): continue
        corps = corps_sans
        ps = re.findall(r'<p\b([^>]*)>(.*?)</p>', corps, re.S)
        if len(ps) < 2: continue
        valeur_idx = next((i for i, (a, _) in enumerate(ps) if re.search(r'text-(xl|2xl|3xl|4xl)', a) and 'font-' in a), None)
        if valeur_idx is None: continue
        libelle = texte(ps[0][1]) if valeur_idx != 0 else texte(ps[1][1])
        valeur = expression(texte(ps[valeur_idx][1]))
        aides = [texte(c) for i, (a, c) in enumerate(ps) if i != valeur_idx and texte(c) != libelle and texte(c)]
        if not libelle or valeur is None or '{{' in libelle or len(aides) > 1: continue
        lib = libelle[:1].upper() + libelle[1:].lower()
        lib = re.sub(r'\b(Pdf|Ens|Id)\b', lambda x: x.group().upper(), lib)
        if '"' in valeur: continue
        attrs = [f'libelle="{lib}"', f':valeur="{valeur}"']
        if aides:
            a = expression(aides[0])
            if a is None or '"' in a: continue
            attrs.append(f':aide="{a}"')
        # La première carte d'une rangée est mise en avant, comme sur les tableaux de bord
        avant = s[max(0, m.start() - 600):m.start()]
        if re.search(r'class="[^"]*\bgrid\b[^"]*"[^>]*>\s*(?:<!--[^>]*-->\s*|\{\{--.*?--\}\}\s*)*$', avant, re.S):
            attrs.insert(0, 'accent')
        retrait = re.search(r'[ \t]*$', s[:m.start()]).group()
        sortie.append(s[pos:m.start()] + (calculs.strip() + '\n' + retrait if calculs else '') + '<x-ui.stat ' + ' '.join(attrs) + ' />')
        pos = fin
        nb += 1
    sortie.append(s[pos:])
    return ''.join(sortie), nb

ecrire = '--ecrire' in sys.argv
total = 0
for f in [a for a in sys.argv[1:] if not a.startswith('--')]:
    s = open(f).read()
    t, nb = convertir(s, f)
    if nb:
        total += nb
        print(f'{nb:2} {f}')
        if ecrire: open(f, 'w').write(t)
print(total, 'cartes')
