// Couleurs composées dans les vues, par exemple bg-{{ $color }}-100 : Tailwind ne peut pas les détecter seul.
const couleurs = '(gray|red|orange|amber|yellow|green|emerald|teal|cyan|blue|indigo|purple|pink)';

const principale = Object.fromEntries(
    [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950].map((n) => [n, `rgb(var(--p-${n}) / <alpha-value>)`]),
);

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './resources/views/**/*.blade.php',
        './app/**/*.php',
    ],

    safelist: [
        { pattern: new RegExp(`^bg-${couleurs}-(50|100|500)$`), variants: ['peer-checked'] },
        { pattern: new RegExp(`^text-${couleurs}-(400|500|600|700|800)$`) },
        { pattern: new RegExp(`^border-${couleurs}-(100|300|500)$`), variants: ['hover', 'peer-checked'] },
        { pattern: new RegExp(`^from-${couleurs}-(500|600)$`) },
        { pattern: new RegExp(`^to-${couleurs}-(600|700)$`) },
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                display: ['Manrope', 'Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
            // Style sobre : pas de graisse au-delà du gras, pas de texte trop fin.
            fontWeight: { light: '400', extrabold: '700', black: '700' },
            colors: {
                // Couleur de l'école : ses nuances sont calculées côté serveur (App\Support\Palette).
                primary: principale,
                // Les anciennes pages écrivent leurs couleurs en bleu, indigo ou violet :
                // elles suivent ainsi la couleur de l'école sans être réécrites.
                blue: principale,
                indigo: principale,
                purple: principale,
                violet: principale,
                sky: principale,
            },
        },
    },
};
