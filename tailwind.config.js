import forms from '@tailwindcss/forms';
import preline from 'preline/plugin';
import defaultTheme from 'tailwindcss/defaultTheme';

// Colores configurables: salen de variables CSS que escribe el servidor
// (app/Support/Theme.php) y se cambian en Configuracion > Colores.
const themed = (name) => `rgb(var(--c-${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{vue,js,ts}',
        './node_modules/preline/dist/*.js',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Barra lateral y su texto.
                side: { DEFAULT: themed('sidebar'), fg: themed('sidebar-fg') },
                // Color de acento: botones, enlaces, foco.
                brand: { DEFAULT: themed('primary'), fg: themed('primary-fg') },
                // Fondo del contenido.
                surface: themed('content'),
            },
        },
    },
    plugins: [forms, preline],
};
