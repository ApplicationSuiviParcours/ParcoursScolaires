/*
 * Animations du site de présentation.
 *
 *   data-reveal="up|fade|scale|left|right"  apparaît quand l'élément entre dans l'écran
 *   data-stagger="90"                        décale l'apparition des enfants data-reveal (ms)
 *   data-delai="200"                         retarde l'apparition (ms)
 *   data-split                               titre révélé mot par mot
 *   data-scroll                              reçoit --p de 0 à 1 pendant qu'il traverse l'écran
 *   data-scroll="entree"                     --p de 0 à 1 pendant qu'il entre dans l'écran
 *   data-spotlight                           lumière qui suit la souris (--mx, --my)
 *   data-entete                              en-tête : classe « defile » dès qu'on descend
 *   data-progression                         barre de lecture de la page
 *
 * Avec « réduire les animations » sur l'appareil, rien ne bouge : tout est visible tout de suite.
 */
const reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const racine = document.documentElement;
racine.classList.toggle('motion', !reduit);
window.motionPret = true;

/** Découpe le texte en mots, en gardant les balises (<span>, <br>…) autour. */
function decouper(element) {
    let i = 0;
    const marcher = (noeud) => {
        [...noeud.childNodes].forEach((enfant) => {
            if (enfant.nodeType === Node.TEXT_NODE) {
                const morceaux = enfant.textContent.split(/(\s+)/);
                const fragment = document.createDocumentFragment();
                morceaux.forEach((m) => {
                    if (!m) return;
                    if (/^\s+$/.test(m)) { fragment.append(document.createTextNode(' ')); return; }
                    const mot = document.createElement('span');
                    mot.className = 'mot';
                    const dedans = document.createElement('span');
                    dedans.className = 'mot-i';
                    dedans.style.setProperty('--i', i++);
                    dedans.textContent = m;
                    mot.append(dedans);
                    fragment.append(mot);
                });
                enfant.replaceWith(fragment);
            } else if (enfant.nodeType === Node.ELEMENT_NODE && !['BR', 'SVG', 'svg'].includes(enfant.tagName)) {
                marcher(enfant);
            }
        });
    };
    marcher(element);
}

function demarrer() {
    document.querySelectorAll('[data-split]').forEach(decouper);

    document.querySelectorAll('[data-stagger]').forEach((parent) => {
        const pas = Number(parent.dataset.stagger) || 90;
        [...parent.children].filter((e) => e.hasAttribute('data-reveal')).forEach((e, n) => e.style.setProperty('--delai', `${n * pas}ms`));
    });
    document.querySelectorAll('[data-delai]').forEach((e) => e.style.setProperty('--delai', `${e.dataset.delai}ms`));

    const aVoir = document.querySelectorAll('[data-reveal], [data-split], [data-vu]');
    if (reduit || !('IntersectionObserver' in window)) {
        aVoir.forEach((e) => { e.classList.add('vu'); e.dispatchEvent(new CustomEvent('vu')); });
    } else {
        const observateur = new IntersectionObserver((entrees) => {
            entrees.forEach((entree) => {
                if (!entree.isIntersecting) return;
                entree.target.classList.add('vu');
                entree.target.dispatchEvent(new CustomEvent('vu'));
                observateur.unobserve(entree.target);
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
        aVoir.forEach((e) => observateur.observe(e));
    }

    // Effets liés au défilement
    const suivis = [...document.querySelectorAll('[data-scroll]')];
    const entete = document.querySelector('[data-entete]');
    const barre = document.querySelector('[data-progression]');
    let enAttente = false;
    let dernier = window.scrollY;

    const mettreAJour = () => {
        enAttente = false;
        const hauteur = window.innerHeight;
        if (!reduit) {
            suivis.forEach((e) => {
                const r = e.getBoundingClientRect();
                const p = e.dataset.scroll === 'entree'
                    ? (hauteur - r.top) / (hauteur * 0.85)
                    : (hauteur - r.top) / (hauteur + r.height);
                e.style.setProperty('--p', Math.min(1, Math.max(0, p)).toFixed(4));
            });
        }
        const y = window.scrollY;
        if (entete) {
            entete.classList.toggle('defile', y > 12);
            entete.classList.toggle('cache', !reduit && y > 480 && y > dernier && !entete.contains(document.activeElement));
        }
        if (barre) {
            const total = document.documentElement.scrollHeight - hauteur;
            barre.style.transform = `scaleX(${total > 0 ? y / total : 0})`;
        }
        dernier = y;
    };
    const demander = () => { if (!enAttente) { enAttente = true; requestAnimationFrame(mettreAJour); } };
    window.addEventListener('scroll', demander, { passive: true });
    window.addEventListener('resize', demander, { passive: true });
    mettreAJour();

    // Lumière qui suit la souris
    if (!reduit && window.matchMedia('(hover: hover)').matches) {
        document.querySelectorAll('[data-spotlight]').forEach((e) => {
            e.addEventListener('pointermove', (ev) => {
                const r = e.getBoundingClientRect();
                e.style.setProperty('--mx', `${ev.clientX - r.left}px`);
                e.style.setProperty('--my', `${ev.clientY - r.top}px`);
            });
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', demarrer);
} else {
    demarrer();
}
