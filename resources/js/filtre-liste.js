// Champ « Rechercher » au-dessus des longues listes d'élèves et de parents.
const SEUIL = 20;
const simple = (texte) => texte.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

function champ(avant, resultat) {
    const recherche = document.createElement('input');
    recherche.type = 'search';
    recherche.autocomplete = 'off';
    recherche.placeholder = 'Rechercher un nom ou un matricule';
    recherche.setAttribute('aria-label', 'Rechercher dans la liste');
    recherche.className = 'mb-2 w-full px-4 py-2 text-sm text-gray-900 bg-white border border-gray-300 rounded-lg';
    const compte = document.createElement('p');
    compte.className = 'mb-2 text-xs text-gray-600';
    compte.setAttribute('role', 'status');
    avant.before(recherche, compte);

    recherche.addEventListener('input', (e) => {
        e.stopPropagation();
        const mots = simple(recherche.value).split(/\s+/).filter(Boolean);
        const nombre = resultat((texte) => mots.every((mot) => texte.includes(mot)));
        compte.textContent = mots.length ? `${nombre} résultat(s)` : '';
    });
    recherche.addEventListener('keydown', (e) => e.key === 'Enter' && e.preventDefault());
}

function filtrerSelect(select) {
    const options = [...select.options].map((o) => ({ o, texte: simple(o.textContent) }));
    const zone = select.closest('.relative') ?? select;

    champ(zone, (garder) => {
        const choisi = select.value;
        const trouves = options.filter(({ o, texte }) => o.value && garder(texte));
        // L'élève déjà choisi reste dans la liste : filtrer ne change jamais la réponse.
        select.replaceChildren(...options.filter(({ o, texte }) => !o.value || o.value === choisi || garder(texte)).map(({ o }) => o));
        select.value = choisi;
        return trouves.length;
    });
}

function filtrerCases(cases) {
    const lignes = cases.map((c) => ({ c, ligne: c.closest('.bg-white'), texte: '' }));
    lignes.forEach((l) => { l.texte = simple(l.ligne.querySelector('label').textContent); });
    const liste = lignes[0].ligne.parentElement;
    // Les enfants déjà cochés passent en tête.
    liste.prepend(...lignes.filter(({ c }) => c.checked).map(({ ligne }) => ligne));

    champ(liste, (garder) => {
        let nombre = 0;
        lignes.forEach(({ c, ligne, texte }) => {
            const trouve = garder(texte);
            nombre += trouve;
            ligne.style.display = trouve || c.checked ? '' : 'none';
        });
        return nombre;
    });
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('select[name="eleve_id"], select[name="parent_eleve_id"]').forEach((select) => {
        // La page d'inscription a déjà sa propre recherche (Tom Select).
        if (select.options.length > SEUIL && !select.tomselect) filtrerSelect(select);
    });

    const cases = [...document.querySelectorAll('.eleve-checkbox')];
    if (cases.length > SEUIL) filtrerCases(cases);
});
