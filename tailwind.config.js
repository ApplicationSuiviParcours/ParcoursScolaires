// Couleurs composées dans les vues, par exemple bg-{{ $color }}-100 : Tailwind ne peut pas les détecter seul.
const couleurs = '(gray|red|orange|amber|yellow|green|emerald|teal|cyan|blue|indigo|purple|pink)';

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
            colors: {
                primary: {
                    50: '#f0f9ff',
                    100: '#e0f2fe',
                    200: '#bae6fd',
                    300: '#7dd3fc',
                    400: '#38bdf8',
                    500: '#0ea5e9',
                    600: '#0284c7',
                    700: '#0369a1',
                    800: '#075985',
                    900: '#0c4a6e',
                },
            },
        },
    },
};
