// Fabrique resources/css/sombre.css : la version sombre des couleurs écrites dans les pages.
// Les pages n'ont pas besoin de classes « dark: » ; celles qui en ont gardent la main,
// car ce fichier est chargé avant les classes de Tailwind.
// Usage : node scripts/generer-sombre.mjs
import { writeFileSync } from 'node:fs';
import couleurs from 'tailwindcss/colors.js';

const sortie = [];
const regle = (selecteurs, decl) => sortie.push(`${[].concat(selecteurs).join(',\n')} { ${decl} }`);
const esc = (c) => c.replace(/\//g, '\\/').replace(/:/g, '\\:');
const sombre = (classe, pseudo = '') => `.dark .${esc(classe)}${pseudo}`;
const avecSurvol = (classe) => [sombre(classe), sombre(`hover:${classe}`, ':hover')];

// --- Gris : surfaces, textes, bordures ---------------------------------
const surfaces = { white: '#161b22', 'gray-50': '#1b212b', 'gray-100': '#212834', 'gray-200': '#2a3240', 'gray-300': '#38414f' };
const textes = { 'gray-950': '#f3f5f7', 'gray-900': '#eef1f4', 'gray-800': '#e2e6eb', 'gray-700': '#c9d1d9', 'gray-600': '#a8b1bc', 'gray-500': '#8d97a3', 'gray-400': '#6f7883', 'gray-300': '#525b66' };
const bordures = { 'gray-50': '#1d232c', 'gray-100': '#232a33', 'gray-200': '#2c333d', 'gray-300': '#3a424d', 'gray-400': '#4a535f' };

for (const [nom, c] of Object.entries(surfaces)) {
    regle(avecSurvol(`bg-${nom}`), `background-color: ${c};`);
    for (let o = 5; o <= 95; o += 5) regle(sombre(`bg-${nom}/${o}`), `background-color: color-mix(in srgb, ${c} ${o}%, transparent);`);
}
for (const [nom, c] of Object.entries(textes)) regle(avecSurvol(`text-${nom}`), `color: ${c};`);
for (const [nom, c] of Object.entries(bordures)) {
    regle(avecSurvol(`border-${nom}`), `border-color: ${c};`);
    regle(`.dark .divide-${nom} > :not([hidden]) ~ :not([hidden])`, `border-color: ${c};`);
}
// Dégradés très clairs utilisés comme fonds de cartes
for (const n of ['white', 'gray-50', 'gray-100']) {
    regle(sombre(`from-${n}`), `--tw-gradient-from: ${surfaces[n]} var(--tw-gradient-from-position); --tw-gradient-to: transparent var(--tw-gradient-to-position); --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to);`);
    regle(sombre(`to-${n}`), `--tw-gradient-to: ${surfaces[n]} var(--tw-gradient-to-position);`);
}

// --- Couleurs : teintes douces sur fond sombre -------------------------
const principale = ['blue', 'indigo', 'purple', 'violet', 'sky', 'primary'];
const etats = ['red', 'rose', 'pink', 'fuchsia', 'orange', 'amber', 'yellow', 'lime', 'green', 'emerald', 'teal', 'cyan', 'slate'];
const ton = (famille, n, alpha = 1) => principale.includes(famille)
    ? `rgb(var(--p-${n}) / ${alpha})`
    : (alpha === 1 ? couleurs[famille][n] : `color-mix(in srgb, ${couleurs[famille][n]} ${Math.round(alpha * 100)}%, transparent)`);

for (const f of [...principale, ...etats]) {
    regle(avecSurvol(`bg-${f}-50`), `background-color: ${ton(f, 500, 0.1)};`);
    regle(avecSurvol(`bg-${f}-100`), `background-color: ${ton(f, 500, 0.16)};`);
    regle(avecSurvol(`bg-${f}-200`), `background-color: ${ton(f, 500, 0.26)};`);
    for (let o = 10; o <= 90; o += 10) regle(sombre(`bg-${f}-50/${o}`), `background-color: ${ton(f, 500, 0.1 * o / 100)};`);
    regle(avecSurvol(`text-${f}-600`), `color: ${ton(f, 400)};`);
    regle(avecSurvol(`text-${f}-700`), `color: ${ton(f, 300)};`);
    for (const n of [800, 900, 950]) regle(avecSurvol(`text-${f}-${n}`), `color: ${ton(f, 200)};`);
    regle(avecSurvol(`border-${f}-100`), `border-color: ${ton(f, 500, 0.22)};`);
    regle(avecSurvol(`border-${f}-200`), `border-color: ${ton(f, 500, 0.3)};`);
    regle(avecSurvol(`border-${f}-300`), `border-color: ${ton(f, 500, 0.45)};`);
    regle(sombre(`ring-${f}-100`), `--tw-ring-color: ${ton(f, 500, 0.25)};`);
    regle(sombre(`ring-${f}-200`), `--tw-ring-color: ${ton(f, 500, 0.35)};`);
    for (const n of [50, 100]) {
        regle(sombre(`from-${f}-${n}`), `--tw-gradient-from: ${ton(f, 500, n === 50 ? 0.08 : 0.14)} var(--tw-gradient-from-position); --tw-gradient-to: transparent var(--tw-gradient-to-position); --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to);`);
        regle(sombre(`via-${f}-${n}`), `--tw-gradient-to: transparent var(--tw-gradient-to-position); --tw-gradient-stops: var(--tw-gradient-from), ${ton(f, 500, n === 50 ? 0.08 : 0.14)} var(--tw-gradient-via-position), var(--tw-gradient-to);`);
        regle(sombre(`to-${f}-${n}`), `--tw-gradient-to: ${ton(f, 500, n === 50 ? 0.08 : 0.14)} var(--tw-gradient-to-position);`);
    }
}

// --- Éléments sans classe : champs, tableaux, barres de défilement -----
regle('.dark', 'color-scheme: dark;');
regle('.dark :where(input:not([type=checkbox], [type=radio], [type=color], [type=range]), select, textarea)', 'background-color: #0f141b; color: #e2e6eb; border-color: #3a424d;');
regle('.dark :where(input, textarea)::placeholder', 'color: #6f7883;');
regle('.dark .placeholder-gray-400::placeholder, .dark .placeholder\\:text-gray-400::placeholder', 'color: #6f7883;');

writeFileSync(new URL('../resources/css/sombre.css', import.meta.url),
    '/* Fichier fabriqué par scripts/generer-sombre.mjs : ne pas modifier à la main. */\n' + sortie.join('\n') + '\n');
console.log(`${sortie.length} règles écrites dans resources/css/sombre.css`);
