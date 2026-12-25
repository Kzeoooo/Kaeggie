import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Montserrat', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                display: ['Montserrat', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
            borderRadius: {
                '2xl': '1rem',
                '3xl': '1.5rem',
                '4xl': '2rem',
            },
            colors: {
                brand: {
                    pink: '#ff1d90',
                    'pink-600': '#d6006f',
                    'pink-soft': '#ffe3f1',
                    cyan: '#00dfe6',
                    'cyan-soft': '#d9fcfd',
                    ink: '#404040',
                    gray: '#737373',
                    'gray-light': '#a6a6a6',
                    surface: '#fff8fb',
                },
            },
        },
    },

    plugins: [forms],
};
